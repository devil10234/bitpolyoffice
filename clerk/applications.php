<?php
require_once '../includes/auth.php';
require_once '../includes/pdf_generator.php';
requireLogin('clerk');
$db=$db2=getDB(); $uid=$_SESSION['user_id'];

if(isset($_GET['action'])){
    $id=(int)($_GET['id']??0);
    $a=$db->prepare("SELECT * FROM applications WHERE id=?"); $a->execute(array($id)); $app=$a->fetch();
    if(!$app) redirect(APP_URL.'/clerk/applications.php','Not found','error');

    if($_GET['action']==='approve' && $app['status']==='Pending'){
        $db->prepare("UPDATE applications SET status='Approved',processed_by=?,approved_at=NOW() WHERE id=?")->execute(array($uid,$id));
        $db->prepare("INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role) VALUES (?,?,?,?,?,?)")->execute(array($id,'bonafide','Approved',$uid,$_SESSION['user_name'],'clerk'));
        addNotification($app['student_id'],"Your Bonafide application ({$app['serial_number']}) has been approved.",'success',$id,'bonafide');
        redirect(APP_URL.'/clerk/applications.php','Application approved!');
    }
    if($_GET['action']==='generate'){
        if($app['status']==='Pending') redirect(APP_URL.'/clerk/applications.php','Please approve first.','error');
        // Fetch full student profile for certificate fields
        $sp=$db->prepare("SELECT s.*,u.name AS sname FROM students s JOIN users u ON u.id=s.user_id WHERE u.id=?");
        $sp->execute(array($app['student_id'])); $stProfile=$sp->fetch();
        if($stProfile) $app=array_merge($stProfile,$app);
        $file=generateBonafidePDF($app,$_SESSION['user_name']);
        // Don't store filename - generate on-demand instead
        $db->prepare("UPDATE applications SET status='Printed',printed_at=NOW(),processed_by=? WHERE id=?")->execute(array($uid,$id));
        $db->prepare("INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role) VALUES (?,?,?,?,?,?)")->execute(array($id,'bonafide','Certificate Generated',$uid,$_SESSION['user_name'],'clerk'));
        addNotification($app['student_id'],"Your Bonafide Certificate ({$app['serial_number']}) is ready for download.",'success',$id,'bonafide');
        sendCertificateEmail($app['student_id'],$app,$file,'bonafide');
        // Open PDF in new tab
        echo '<script>window.open("'.APP_URL.'/includes/download_certificate.php?type=bonafide&id='.urlencode($id).'&sid='.urlencode(getActiveSid()).'","_blank");window.location="'.APP_URL.'/clerk/applications.php?sid='.urlencode(getActiveSid()).'&msg='.urlencode('Certificate generated!').'"; </script>';
        exit;
    }
}

$status=trim($_GET['status']??'All'); $search=trim($_GET['search']??'');
$where=array('1=1'); $params=array();
if($status!=='All'){$where[]='a.status=?';$params[]=$status;}
if($search){$where[]='(a.student_name LIKE ? OR a.roll_number LIKE ? OR a.serial_number LIKE ?)';$params=array_merge($params,array("%$search%","%$search%","%$search%"));}
$wstr=implode(' AND ',$where);
$stmt=$db->prepare("SELECT a.* FROM applications a WHERE $wstr ORDER BY a.created_at DESC");
$stmt->execute($params); $apps=$stmt->fetchAll();
$st=$db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a,SUM(status='Printed') pr FROM applications")->fetch();

$pageTitle='Bonafide Requests'; $role='clerk';
include '../includes/header.php';
?>
<?php if(isset($_GET['msg'])):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($_GET['msg'])?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if(isset($_GET['error'])):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($_GET['error'])?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="row g-3 mb-4">
  <?php foreach(array(array('Total',$st['t'],'#e0e7ff','#3730a3'),array('Pending',$st['p'],'#fef3c7','#92400e'),array('Approved',$st['a'],'#dcfce7','#065f46'),array('Printed',$st['pr'],'#dbeafe','#1e40af')) as $c):?>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?=$c[0]?></div><div class="stat-value" style="color:<?=$c[3]?>"><?=$c[1]?></div></div></div>
  <?php endforeach;?>
</div>

<div class="card mb-3"><div class="card-body py-3">
  <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
    <input type="hidden" name="sid" value="<?=getActiveSid()?>">
    <div><select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><?php foreach(array('All','Pending','Approved','Printed') as $o):?><option <?=$status===$o?'selected':''?>><?=$o?></option><?php endforeach;?></select></div>
    <div class="flex-grow-1"><input type="text" name="search" class="form-control form-control-sm" placeholder="Search name, roll, serial..." value="<?=h($search)?>"></div>
    <button type="submit" class="btn btn-sm btn-app"><i class="bi bi-search"></i></button>
    <?php if($search||$status!=='All'):?><a href="<?=withSid('?')?>" class="btn btn-sm btn-outline-secondary">Clear</a><?php endif;?>
  </form>
</div></div>

<div class="card"><div class="card-body p-0">
  <?php if(empty($apps)):?><div class="text-center py-5 text-muted"><h6>No applications found</h6></div>
  <?php else:?>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Serial</th><th>Student</th><th>Branch/Year</th><th>Purpose</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($apps as $a):?>
      <tr>
        <td><code style="font-size:11px;"><?=h($a['serial_number'])?></code></td>
        <td><div class="fw-500 small"><?=h($a['student_name'])?></div><small class="text-muted"><?=h($a['roll_number'])?></small></td>
        <td class="small"><?=h($a['branch'])?><br><span class="text-muted">Yr <?=$a['year']?></span></td>
        <td class="small"><?=$a['purpose']==='Other'?h($a['other_purpose']):h($a['purpose'])?></td>
        <td class="text-muted small"><?=date('d M Y',strtotime($a['created_at']))?></td>
        <td><span class="sbadge sb-<?=strtolower($a['status'])?>"><?=$a['status']?></span></td>
        <td>
          <div class="d-flex gap-1 flex-wrap">
            <?php if($a['status']==='Pending'):?>
            <a href="?action=approve&id=<?=$a['id']?>" class="btn btn-sm btn-success" onclick="return confirm('Approve?')"><i class="bi bi-check-lg"></i></a>
            <?php endif;?>
            <?php if($a['status']!=='Pending'):?>
            <a href="?action=generate&id=<?=$a['id']?>" class="btn btn-sm btn-app" onclick="return confirm('Generate PDF?')"><i class="bi bi-file-pdf"></i></a>
            <?php endif;?>
            <?php if($a['status']==='Printed'):?>
            <a href="<?=APP_URL?>/includes/download_certificate.php?type=bonafide&id=<?=$a['id']?>&sid=<?=urlencode(getActiveSid())?>" class="btn btn-sm btn-gold"><i class="bi bi-download"></i></a>
            <?php endif;?>
          </div>
        </td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php endif;?>
</div></div>

<?php include '../includes/footer.php'; ?>
