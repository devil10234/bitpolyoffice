<?php
require_once '../includes/auth.php';
requireLogin('admin');
$db=getDB();
$status=trim($_GET['status']??'All'); $search=trim($_GET['search']??'');
$where=array('1=1'); $params=array();
if($status!=='All'){$where[]='status=?';$params[]=$status;}
if($search){$where[]='(student_name LIKE ? OR roll_number LIKE ? OR serial_number LIKE ?)';$params=array_merge($params,array("%$search%","%$search%","%$search%"));}
$stmt=$db->prepare("SELECT * FROM tc_applications WHERE ".implode(' AND ',$where)." ORDER BY created_at DESC");
$stmt->execute($params); $apps=$stmt->fetchAll();
$st=$db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a,SUM(status='Rejected') r FROM tc_applications")->fetch();
$pageTitle='All TC Applications'; $role='admin';
include '../includes/header.php';
?>
<div class="row g-3 mb-4">
  <?php foreach(array(array('Total',$st['t'],'#e0e7ff','#3730a3'),array('Pending',$st['p'],'#fef3c7','#92400e'),array('Approved',$st['a'],'#dcfce7','#065f46'),array('Rejected',$st['r'],'#fee2e2','#991b1b')) as $c):?>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?=$c[0]?></div><div class="stat-value" style="color:<?=$c[3]?>"><?=$c[1]?></div></div></div>
  <?php endforeach;?>
</div>
<div class="card mb-3"><div class="card-body py-3">
  <form method="GET" class="d-flex gap-2 flex-wrap">
    <input type="hidden" name="sid" value="<?=getActiveSid()?>">
    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><?php foreach(array('All','Pending','Approved','Rejected') as $o):?><option <?=$status===$o?'selected':''?>><?=$o?></option><?php endforeach;?></select>
    <input type="text" name="search" class="form-control form-control-sm flex-grow-1" placeholder="Search..." value="<?=h($search)?>">
    <button type="submit" class="btn btn-sm btn-app"><i class="bi bi-search"></i></button>
  </form>
</div></div>
<div class="card"><div class="card-body p-0">
  <?php if(empty($apps)):?><div class="text-center py-5 text-muted"><h6>No TC applications</h6></div>
  <?php else:?>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Serial</th><th>Student</th><th>Branch</th><th>Date</th><th>Status</th><th>Prints</th><th>Clearance</th></tr></thead>
      <tbody>
      <?php foreach($apps as $a):?>
      <tr>
        <td><code style="font-size:11px;"><?=h($a['serial_number'])?></code></td>
        <td class="small"><?=h($a['student_name'])?><br><span class="text-muted"><?=h($a['roll_number'])?></span></td>
        <td class="small"><?=h($a['branch'])?></td>
        <td class="text-muted small"><?=date('d M Y',strtotime($a['created_at']))?></td>
        <td><span class="sbadge sb-<?=strtolower($a['status'])?>"><?=$a['status']?></span></td>
        <td class="small">
          <?php if($a['print_count']>0):?>
          <span class="sbadge" style="background:<?=$a['print_count']>1?'#fee2e2':'#dcfce7'?>;color:<?=$a['print_count']>1?'#991b1b':'#065f46'?>;">
            <?=$a['print_count']>1?'DUPLICATE':'ORIGINAL'?>
          </span> <?=$a['print_count']?>x
          <?php else:?>—<?php endif;?>
        </td>
        <td><a href="<?=APP_URL?>/uploads/clearance/<?=h($a['clearance_file'])?>" target="_blank" class="btn btn-sm btn-outline-secondary py-1 px-2"><i class="bi bi-eye"></i></a></td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php endif;?>
</div></div>
<?php include '../includes/footer.php'; ?>
