<?php
require_once '../includes/auth.php';
require_once '../includes/pdf_generator.php';
requireLogin('clerk');
$db=getDB(); $uid=$_SESSION['user_id'];

if(isset($_GET['action'])){
    $id=(int)($_GET['id']??0);
    $ar=$db->prepare("SELECT * FROM tc_applications WHERE id=?"); $ar->execute(array($id)); $app=$ar->fetch();
    if(!$app) redirect(APP_URL.'/clerk/tc_requests.php','Not found','error');

    if($_GET['action']==='approve' && $app['status']==='Pending'){
        $db->prepare("UPDATE tc_applications SET status='Approved',processed_by=?,approved_at=NOW() WHERE id=?")->execute(array($uid,$id));
        $db->prepare("INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role) VALUES (?,?,?,?,?,?)")->execute(array($id,'tc','TC Approved',$uid,$_SESSION['user_name'],'clerk'));
        addNotification($app['student_id'],"Your TC application ({$app['serial_number']}) has been approved.",'success',$id,'tc');
        redirect(APP_URL.'/clerk/tc_requests.php','TC approved!');
    }

    if($_GET['action']==='reject'){
        $remarks=trim($_POST['remarks']??'');
        $db->prepare("UPDATE tc_applications SET status='Rejected',processed_by=?,remarks=? WHERE id=?")->execute(array($uid,$remarks?$remarks:'Rejected by clerk',$id));
        addNotification($app['student_id'],"Your TC application ({$app['serial_number']}) was rejected.",'error',$id,'tc');
        redirect(APP_URL.'/clerk/tc_requests.php','TC rejected.');
    }

    if($_GET['action']==='print'){
        if($app['status']!=='Approved') redirect(APP_URL.'/clerk/tc_requests.php','Approve TC first.','error');
        // Fetch full student profile for certificate fields
        $sp=$db->prepare("SELECT s.*,u.name,u.email FROM students s JOIN users u ON u.id=s.user_id WHERE u.id=?");
        $sp->execute(array($app['student_id'])); $stProfile=$sp->fetch();
        $app=array_merge($app, $stProfile?$stProfile:array());
        // Determine ORIGINAL vs DUPLICATE
        $isDuplicate = $app['print_count'] > 0;
        $file = generateTCPDF($app,$_SESSION['user_name'],$isDuplicate);
        // Don't store filename - generate on-demand instead
        $db->prepare("UPDATE tc_applications SET print_count=print_count+1 WHERE id=?")->execute(array($id));
        $db->prepare("INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role,remarks) VALUES (?,?,?,?,?,?,?)")
           ->execute(array($id,'tc',$isDuplicate?'TC Duplicate Printed':'TC Original Printed',$uid,$_SESSION['user_name'],'clerk',$isDuplicate?'DUPLICATE':'ORIGINAL'));
        if(!$isDuplicate){
            addNotification($app['student_id'],"Your Transfer Certificate ({$app['serial_number']}) has been printed by the clerk.",'info',$id,'tc');
        }
        echo '<script>window.open("'.APP_URL.'/includes/download_certificate.php?type=tc&id='.urlencode($id).'&sid='.urlencode(getActiveSid()).'","_blank");window.location="'.APP_URL.'/clerk/tc_requests.php?sid='.urlencode(getActiveSid()).'&msg='.urlencode($isDuplicate?'Duplicate TC printed!':'Original TC printed!').'"; </script>';
        exit;
    }
}

$status=trim($_GET['status']??'All'); $search=trim($_GET['search']??'');
$where=array('1=1'); $params=array();
if($status!=='All'){$where[]='status=?';$params[]=$status;}
if($search){$where[]='(student_name LIKE ? OR roll_number LIKE ? OR serial_number LIKE ?)';$params=array_merge($params,array("%$search%","%$search%","%$search%"));}
$wstr=implode(' AND ',$where);
$stmt=$db->prepare("SELECT * FROM tc_applications WHERE $wstr ORDER BY created_at DESC");
$stmt->execute($params); $apps=$stmt->fetchAll();
$st=$db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a,SUM(status='Rejected') r FROM tc_applications")->fetch();

$pageTitle='TC Requests'; $role='clerk';
include '../includes/header.php';
?>
<?php if(isset($_GET['msg'])):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($_GET['msg'])?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="row g-3 mb-4">
  <?php foreach(array(array('Total',$st['t'],'#e0e7ff','#3730a3'),array('Pending',$st['p'],'#fef3c7','#92400e'),array('Approved',$st['a'],'#dcfce7','#065f46'),array('Rejected',$st['r'],'#fee2e2','#991b1b')) as $c):?>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?=$c[0]?></div><div class="stat-value" style="color:<?=$c[3]?>"><?=$c[1]?></div></div></div>
  <?php endforeach;?>
</div>

<div class="card mb-3"><div class="card-body py-3">
  <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
    <input type="hidden" name="sid" value="<?=getActiveSid()?>">
    <div><select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><?php foreach(array('All','Pending','Approved','Rejected') as $o):?><option <?=$status===$o?'selected':''?>><?=$o?></option><?php endforeach;?></select></div>
    <div class="flex-grow-1"><input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="<?=h($search)?>"></div>
    <button type="submit" class="btn btn-sm btn-app"><i class="bi bi-search"></i></button>
  </form>
</div></div>

<div class="card"><div class="card-body p-0">
  <?php if(empty($apps)):?><div class="text-center py-5 text-muted"><h6>No TC requests found</h6></div>
  <?php else:?>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Serial</th><th>Student</th><th>Branch</th><th>Date</th><th>Clearance</th><th>Status</th><th>Print</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($apps as $a):?>
      <tr>
        <td><code style="font-size:11px;"><?=h($a['serial_number'])?></code></td>
        <td><div class="fw-500 small"><?=h($a['student_name'])?></div><small class="text-muted"><?=h($a['roll_number'])?></small></td>
        <td class="small"><?=h($a['branch'])?></td>
        <td class="text-muted small"><?=date('d M Y',strtotime($a['created_at']))?></td>
        <td>
          <?php $cExt=pathinfo($a['clearance_file'],PATHINFO_EXTENSION);?>
          <a href="<?=APP_URL?>/uploads/clearance/<?=h($a['clearance_file'])?>" target="_blank" class="btn btn-sm btn-outline-secondary">
            <i class="bi <?=$cExt==='pdf'?'bi-file-earmark-pdf':'bi-image'?> me-1"></i>View
          </a>
        </td>
        <td><span class="sbadge sb-<?=strtolower($a['status'])?>"><?=$a['status']?></span></td>
        <td class="small">
          <?php if($a['print_count']>0):?>
          <span class="sbadge" style="background:#fee2e2;color:#991b1b;"><?=$a['print_count']>1?'DUPLICATE':'ORIGINAL'?></span>
          <small class="text-muted d-block"><?=$a['print_count']?>x</small>
          <?php else:?>—<?php endif;?>
        </td>
        <td>
          <div class="d-flex gap-1 flex-wrap">
            <?php if($a['status']==='Pending'):?>
            <a href="?action=approve&id=<?=$a['id']?>" class="btn btn-sm btn-success" onclick="return confirm('Approve TC?')"><i class="bi bi-check-lg"></i></a>
            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal" data-id="<?=$a['id']?>"><i class="bi bi-x-lg"></i></button>
            <?php endif;?>
            <?php if($a['status']==='Approved'):?>
            <a href="?action=print&id=<?=$a['id']?>" class="btn btn-sm btn-app" onclick="return confirm('<?=$a['print_count']>0?'Print DUPLICATE TC?':'Print ORIGINAL TC?'?>')">
              <i class="bi bi-printer me-1"></i><?=$a['print_count']>0?'Duplicate':'Print TC'?>
            </a>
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

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content border-0 shadow">
      <div class="modal-header"><h6 class="modal-title fw-600">Reject TC Application</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="id" id="rejectAppId">
          <label class="form-label">Reason for Rejection</label>
          <textarea name="remarks" class="form-control" rows="3" placeholder="Enter rejection reason..."></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-danger" id="rejectSubmitBtn">Reject</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('rejectModal').addEventListener('show.bs.modal',function(e){
  var id=e.relatedTarget.dataset.id;
  var sid = (new URLSearchParams(window.location.search)).get('sid') || '';
  document.getElementById('rejectSubmitBtn').closest('form').action='?action=reject&id='+id+(sid?'&sid='+encodeURIComponent(sid):'');
});
</script>

<?php include '../includes/footer.php'; ?>
