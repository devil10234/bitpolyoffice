<?php
require_once '../includes/auth.php';
requireLogin('clerk');
$db=getDB();

// Auto-refresh AJAX endpoint
if (isset($_GET['ajax']) && $_GET['ajax'] === 'refresh') {
    header('Content-Type: application/json');
    $stats = [];
    $stats['bonafide'] = $db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a,SUM(status='Printed') pr FROM applications")->fetch();
    $stats['tc'] = $db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a FROM tc_applications")->fetch();
    $stats['exam'] = $db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a FROM exam_applications")->fetch();
    echo json_encode($stats);
    exit;
}

$bs=$db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a,SUM(status='Printed') pr FROM applications")->fetch();
$ts=$db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a FROM tc_applications")->fetch();
$es=$db->query("SELECT COUNT(*) t,SUM(status='Pending') p,SUM(status='Approved') a FROM exam_applications")->fetch();
$pendingB=$db->query("SELECT * FROM applications WHERE status='Pending' ORDER BY created_at ASC LIMIT 8")->fetchAll();
$pendingT=$db->query("SELECT * FROM tc_applications WHERE status='Pending' ORDER BY created_at ASC LIMIT 8")->fetchAll();
$pendingE=$db->query("SELECT * FROM exam_applications WHERE status='Pending' ORDER BY created_at ASC LIMIT 6")->fetchAll();
$pageTitle='Clerk Dashboard'; $role='clerk';
include '../includes/header.php';
?>

<style>
.stat-card { transition: transform 0.2s; }
.stat-card:hover { transform: translateY(-2px); }
.pulse-dot { 
    width: 8px; 
    height: 8px; 
    background: #10b981; 
    border-radius: 50%; 
    display: inline-block; 
    margin-right: 6px;
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}
</style>

<?php if(isset($_GET['msg'])):?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle me-2"></i><?=h($_GET['msg'])?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif;?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1>Welcome, <?=h($_SESSION['user_name'])?></h1>
            <p><span class="pulse-dot"></span>Live dashboard - Auto-refreshing every 10 seconds</p>
        </div>
        <div class="text-end">
            <small class="text-muted d-block">Last updated: <span id="last-update"><?=date('H:i:s')?></span></small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach(array(
      array('Bonafide Total',$bs['t'],'bi-file-earmark','#e0e7ff','#3730a3','bonafide-total'),
      array('Bonafide Pending',$bs['p'],'bi-hourglass','#fef3c7','#92400e','bonafide-pending'),
      array('TC Total',$ts['t'],'bi-file-earmark-text','#fdf4ff','#6b21a8','tc-total'),
      array('TC Pending',$ts['p'],'bi-hourglass-split','#fee2e2','#991b1b','tc-pending'),
      array('Exam Pending',$es['p'],'bi-journal-text','#fef3c7','#78350f','exam-pending'),
      array('Exam Total',$es['t'],'bi-journal-check','#dcfce7','#065f46','exam-total')
  ) as $c):?>
  <div class="col-6 col-md-4 col-lg-2">
    <div class="stat-card">
      <div class="d-flex align-items-center gap-2">
        <div class="stat-icon" style="background:<?=$c[3]?>;color:<?=$c[4]?>;width:38px;height:38px;font-size:16px;">
            <i class="bi <?=$c[2]?>"></i>
        </div>
        <div>
            <div class="stat-label" style="font-size:11px;"><?=$c[0]?></div>
            <div class="stat-value" style="font-size:22px;" id="<?=$c[5]?>"><?=$c[1]?></div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach;?>
</div>

<div class="row g-4">
  <!-- Pending Bonafide -->
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-bell-fill text-warning me-2"></i>Pending Bonafide</span>
        <a href="<?=APP_URL?>/clerk/applications.php" class="btn btn-sm btn-app">View All</a>
      </div>
      <div class="card-body p-0">
        <?php if(empty($pendingB)):?><div class="text-center py-4 text-muted small">🎉 No pending bonafide requests.</div>
        <?php else:?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Student</th><th>Purpose</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach($pendingB as $a):?>
            <tr>
              <td><div class="fw-500 small"><?=h($a['student_name'])?></div><small class="text-muted"><?=h($a['roll_number'])?></small></td>
              <td class="small"><?=$a['purpose']==='Other'?h($a['other_purpose']):h($a['purpose'])?></td>
              <td>
                <a href="<?=s(APP_URL.'/clerk/applications.php?action=approve&id='.$a['id'])?>" class="btn btn-sm btn-success" onclick="return confirm('Approve?')"><i class="bi bi-check-lg"></i></a>
              </td>
            </tr>
            <?php endforeach;?>
            </tbody>
          </table>
        </div>
        <?php endif;?>
      </div>
    </div>
  </div>

  <!-- Pending TC -->
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-bell-fill text-danger me-2"></i>Pending TC Requests</span>
        <a href="<?=APP_URL?>/clerk/tc_requests.php" class="btn btn-sm btn-app">View All</a>
      </div>
      <div class="card-body p-0">
        <?php if(empty($pendingT)):?><div class="text-center py-4 text-muted small">🎉 No pending TC requests.</div>
        <?php else:?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Student</th><th>Branch</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach($pendingT as $a):?>
            <tr>
              <td><div class="fw-500 small"><?=h($a['student_name'])?></div><small class="text-muted"><?=h($a['roll_number'])?></small></td>
              <td class="small"><?=h($a['branch'])?></td>
              <td>
                <a href="<?=s(APP_URL.'/clerk/tc_requests.php?action=approve&id='.$a['id'])?>" class="btn btn-sm btn-success" onclick="return confirm('Approve TC?')"><i class="bi bi-check-lg"></i></a>
              </td>
            </tr>
            <?php endforeach;?>
            </tbody>
          </table>
        </div>
        <?php endif;?>
      </div>
    </div>
  </div>
</div>

<!-- Pending Exam Forms row -->
<div class="row g-4 mt-1">
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-journal-text text-warning me-2"></i>Pending Exam Form Requests</span>
        <a href="<?=APP_URL?>/clerk/exam_requests.php?tab=submitted&status=Pending" class="btn btn-sm btn-app">View All</a>
      </div>
      <div class="card-body p-0">
        <?php if(empty($pendingE)):?>
        <div class="text-center py-4 text-muted small">🎉 No pending exam form requests.</div>
        <?php else:?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Student</th><th>Branch / Year</th><th>Exam Type</th><th>Submitted</th><th>Files</th></tr></thead>
            <tbody>
            <?php foreach($pendingE as $a):?>
            <tr>
              <td>
                <div class="fw-600 small"><?=h($a['student_name'])?></div>
                <small class="text-muted"><?=h($a['roll_number'])?></small>
              </td>
              <td class="small"><?=h($a['branch'])?><br><span class="text-muted"><?=yearLabel($a['year'])?></span></td>
              <td>
                <span class="sbadge" style="background:<?=$a['exam_type']==='Regular'?'#e0e7ff':'#fef3c7'?>;color:<?=$a['exam_type']==='Regular'?'#3730a3':'#92400e'?>;">
                  <?=h($a['exam_type'])?>
                </span>
              </td>
              <td class="text-muted small"><?=date('d M Y',strtotime($a['created_at']))?></td>
              <td>
                <a href="<?=APP_URL?>/clerk/exam_requests.php?tab=submitted&status=Pending" class="btn btn-sm btn-app py-1 px-2">
                  <i class="bi bi-eye me-1"></i>Review
                </a>
              </td>
            </tr>
            <?php endforeach;?>
            </tbody>
          </table>
        </div>
        <?php endif;?>
      </div>
    </div>
  </div>
</div>

<script>
// Auto-refresh every 10 seconds
setInterval(function() {
    fetch('?ajax=refresh')
        .then(response => response.json())
        .then(data => {
            // Update bonafide stats
            document.getElementById('bonafide-total').textContent = data.bonafide.t;
            document.getElementById('bonafide-pending').textContent = data.bonafide.p;
            
            // Update TC stats
            document.getElementById('tc-total').textContent = data.tc.t;
            document.getElementById('tc-pending').textContent = data.tc.p;
            
            // Update exam stats
            document.getElementById('exam-total').textContent = data.exam.t;
            document.getElementById('exam-pending').textContent = data.exam.p;
            
            // Update timestamp
            document.getElementById('last-update').textContent = new Date().toLocaleTimeString();
        })
        .catch(error => console.error('Auto-refresh failed:', error));
}, 10000); // 10 seconds
</script>

<?php include '../includes/footer.php'; ?>
