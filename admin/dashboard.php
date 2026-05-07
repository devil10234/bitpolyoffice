<?php
require_once '../includes/auth.php';
requireLogin('admin');
$db=getDB();
$totS=$db->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totC=$db->query("SELECT COUNT(*) FROM users WHERE role='clerk'")->fetchColumn();
$bs=$db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Printed') pr FROM applications")->fetch();
$tc=$db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a FROM tc_applications")->fetch();
$byYear=$db->query("SELECT year,COUNT(*) c FROM students GROUP BY year ORDER BY year")->fetchAll();
$byPurp=$db->query("SELECT purpose,COUNT(*) c FROM applications GROUP BY purpose ORDER BY c DESC")->fetchAll();
$recentB=$db->query("SELECT * FROM applications ORDER BY created_at DESC LIMIT 8")->fetchAll();
$pageTitle='Admin Dashboard'; $role='admin';
include '../includes/header.php';
?>
<div class="page-header mb-4"><h1>System Overview</h1><p>BitPolyOffice — Administration Panel</p></div>

<div class="row g-3 mb-4">
  <?php foreach(array(array('Students',$totS,'bi-people','#e0e7ff','#3730a3'),array('Clerks',$totC,'bi-person-badge','#fdf4ff','#6b21a8'),array('Bonafide',$bs['t'],'bi-file-earmark','#dbeafe','#1e40af'),array('BF Pending',$bs['p'],'bi-hourglass','#fef3c7','#92400e'),array('TC Total',$tc['t'],'bi-file-earmark-text','#dcfce7','#065f46'),array('TC Pending',$tc['p'],'bi-hourglass-split','#fee2e2','#991b1b')) as $c):?>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="stat-card">
      <div class="d-flex align-items-center gap-2">
        <div class="stat-icon" style="background:<?=$c[3]?>;color:<?=$c[4]?>;width:38px;height:38px;font-size:17px;"><i class="bi <?=$c[2]?>"></i></div>
        <div><div class="stat-label" style="font-size:11px;"><?=$c[0]?></div><div class="stat-value" style="font-size:22px;"><?=$c[1]?></div></div>
      </div>
    </div>
  </div>
  <?php endforeach;?>
</div>

<div class="card mb-4"><div class="card-header">⚡ Quick Actions</div>
  <div class="card-body d-flex gap-2 flex-wrap">
    <a href="<?=APP_URL?>/admin/students.php" class="btn btn-app btn-sm"><i class="bi bi-person-plus me-1"></i>Add Student</a>
    <a href="<?=APP_URL?>/admin/clerks.php"   class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-plus me-1"></i>Add Clerk</a>
    <a href="<?=APP_URL?>/admin/settings.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-gear me-1"></i>Settings</a>
    <a href="<?=APP_URL?>/admin/passwords.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-key me-1"></i>Passwords</a>
    <a href="<?=APP_URL?>/admin/documents.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-folder-plus me-1"></i>Upload Docs</a>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6">
    <div class="card h-100"><div class="card-header">👥 Students by Year</div>
      <div class="card-body">
        <?php
        $yc=array(1=>'#3730a3',2=>'#065f46',3=>'#6b21a8',100=>'#991b1b');
        $totSt=max(1,$totS);
        foreach($byYear as $row):
          $pct=round(($row['c']/$totSt)*100);
        ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span class="small fw-500" style="color:<?=$yc[$row['year']]?>"><?=yearLabel($row['year'])?></span>
            <span class="small text-muted"><?=$row['c']?> (<?=$pct?>%)</span>
          </div>
          <div class="progress" style="height:8px;border-radius:999px;">
            <div class="progress-bar" style="width:<?=$pct?>%;background:<?=$yc[$row['year']]?>;border-radius:999px;"></div>
          </div>
        </div>
        <?php endforeach;?>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-header">📊 Applications by Purpose</div>
      <div class="card-body">
        <?php $totA=max(1,$bs['t']); foreach($byPurp as $row): $pct=round(($row['c']/$totA)*100);?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span class="small fw-500"><?=h($row['purpose'])?></span>
            <span class="small text-muted"><?=$row['c']?> (<?=$pct?>%)</span>
          </div>
          <div class="progress" style="height:8px;border-radius:999px;">
            <div class="progress-bar" style="width:<?=$pct?>%;background:#c9a84c;border-radius:999px;"></div>
          </div>
        </div>
        <?php endforeach; if(empty($byPurp)):?><p class="text-muted small">No data</p><?php endif;?>
      </div>
    </div>
  </div>
</div>

<div class="card"><div class="card-header d-flex justify-content-between">
  Recent Applications <a href="<?=APP_URL?>/admin/applications.php" class="btn btn-sm btn-outline-secondary">View All</a>
</div>
<div class="card-body p-0">
  <?php if(empty($recentB)):?><div class="text-center py-4 text-muted small">No applications</div>
  <?php else:?>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Serial</th><th>Student</th><th>Purpose</th><th>Date</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach($recentB as $a):?>
      <tr>
        <td><code style="font-size:11px;"><?=h($a['serial_number'])?></code></td>
        <td class="small"><?=h($a['student_name'])?><br><span class="text-muted"><?=h($a['roll_number'])?></span></td>
        <td class="small"><?=$a['purpose']==='Other'?h($a['other_purpose']):h($a['purpose'])?></td>
        <td class="text-muted small"><?=date('d M Y',strtotime($a['created_at']))?></td>
        <td><span class="sbadge sb-<?=strtolower($a['status'])?>"><?=$a['status']?></span></td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php endif;?>
</div></div>

<!-- System Notifications (newest first) -->
<?php
$allNotifs = $db->query("SELECT n.*,u.name uname,u.role urole FROM notifications n JOIN users u ON u.id=n.user_id ORDER BY n.created_at DESC LIMIT 30")->fetchAll();
?>
<div class="card mt-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-bell-fill text-warning me-2"></i>Recent System Notifications</span>
    <span class="text-muted" style="font-size:12px;"><?=count($allNotifs)?> shown</span>
  </div>
  <div class="card-body p-0">
    <?php if(empty($allNotifs)):?>
    <div class="text-center py-4 text-muted small">No notifications yet.</div>
    <?php else:?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>User</th><th>Role</th><th>Message</th><th>Type</th><th>Date</th><th>Read</th></tr></thead>
        <tbody>
        <?php foreach($allNotifs as $n):?>
        <tr class="<?= $n['is_read'] ? '' : 'table-warning' ?>">
          <td class="small fw-600"><?=h($n['uname'])?></td>
          <td><span class="sbadge" style="background:<?=$n['urole']==='student'?'#e0e7ff':($n['urole']==='clerk'?'#dcfce7':'#fdf4ff')?>;color:<?=$n['urole']==='student'?'#3730a3':($n['urole']==='clerk'?'#065f46':'#6b21a8')?>;font-size:11px;"><?=ucfirst(h($n['urole']))?></span></td>
          <td class="small" style="max-width:300px;">
            <?= $n['type']==='success'?'✅':($n['type']==='warning'?'⚠️':($n['type']==='error'?'❌':'ℹ️')) ?>
            <?=h($n['message'])?>
          </td>
          <td><span class="sbadge" style="font-size:11px;background:<?=$n['type']==='success'?'#dcfce7':($n['type']==='error'?'#fee2e2':($n['type']==='warning'?'#fef3c7':'#e0e7ff'))?>;color:<?=$n['type']==='success'?'#065f46':($n['type']==='error'?'#991b1b':($n['type']==='warning'?'#92400e':'#3730a3'))?>;"><?=ucfirst(h($n['type']))?></span></td>
          <td class="text-muted small" style="white-space:nowrap;"><?=date('d M Y, H:i',strtotime($n['created_at']))?></td>
          <td><?= $n['is_read'] ? '<span class="text-success small">✓ Read</span>' : '<span class="text-warning small fw-600">Unread</span>' ?></td>
        </tr>
        <?php endforeach;?>
        </tbody>
      </table>
    </div>
    <?php endif;?>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
