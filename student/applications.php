<?php
require_once '../includes/auth.php';
requireLogin('student');
$db=$db2=getDB(); $uid=$_SESSION['user_id'];
$filter=$_GET['status']??'All';
$where=$filter!=='All'?'AND status=:st':'';
$stmt=$db->prepare("SELECT * FROM applications WHERE student_id=:uid $where ORDER BY created_at DESC");
$p=array(':uid'=>$uid); if($filter!=='All')$p[':st']=$filter;
$stmt->execute($p); $apps=$stmt->fetchAll();
$cnt=$db->prepare("SELECT status,COUNT(*) c FROM applications WHERE student_id=? GROUP BY status");
$cnt->execute(array($uid)); $cArr=array('All'=>0,'Pending'=>0,'Approved'=>0,'Printed'=>0);
foreach($cnt->fetchAll() as $r){$cArr[$r['status']]=$r['c'];$cArr['All']+=$r['c'];}
$pageTitle='My Bonafide Applications'; $role='student';
include '../includes/header.php';
?>
<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h1>My Bonafide Applications</h1><p>Track all your certificate requests</p></div>
    <?php if($_SESSION['year']!=100):?><a href="<?=APP_URL?>/student/apply.php" class="btn btn-app"><i class="bi bi-plus-lg me-1"></i>New Application</a><?php endif;?>
  </div>
</div>
<div class="d-flex gap-2 mb-4 flex-wrap">
  <?php foreach(array('All','Pending','Approved','Printed') as $tab):?>
  <a href="?status=<?=$tab?>" class="btn btn-sm <?=$filter===$tab?'btn-app':'btn-outline-secondary'?>">
    <?=$tab?> <span class="badge bg-light text-dark ms-1"><?=$cArr[$tab]?></span>
  </a>
  <?php endforeach;?>
</div>
<div class="card">
  <div class="card-body p-0">
    <?php if(empty($apps)):?>
    <div class="text-center py-5 text-muted"><i class="bi bi-file-earmark-x" style="font-size:48px;opacity:.25;display:block;margin-bottom:12px;"></i><h6>No applications found</h6></div>
    <?php else:?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Serial No.</th><th>Purpose</th><th>Applied On</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($apps as $a):?>
        <tr>
          <td><code style="font-size:11px;"><?=h($a['serial_number'])?></code></td>
          <td class="small"><?=$a['purpose']==='Other'?'Other: '.h($a['other_purpose']):h($a['purpose'])?></td>
          <td class="text-muted small"><?=date('d M Y',strtotime($a['created_at']))?></td>
          <td><span class="sbadge sb-<?=strtolower($a['status'])?>"><?=$a['status']?></span></td>
          <td class="text-muted small"><?=$a['printed_at']?date('d M Y',strtotime($a['printed_at'])):($a['approved_at']?date('d M Y',strtotime($a['approved_at'])):'—')?></td>
          <td>
            <?php if($a['status']==='Printed'):?>
            <a href="<?=APP_URL?>/includes/download_certificate.php?type=bonafide&id=<?=$a['id']?>&sid=<?=urlencode(getActiveSid())?>" class="btn btn-sm btn-gold"><i class="bi bi-file-earmark-pdf me-1"></i>Download</a>
            <?php elseif($a['status']==='Pending'):?><span class="text-muted small">⏳ Awaiting</span>
            <?php else:?><span class="text-muted small">Processing</span><?php endif;?>
          </td>
        </tr>
        <?php endforeach;?>
        </tbody>
      </table>
    </div>
    <?php endif;?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
