<?php
require_once '../includes/auth.php';
requireLogin('student');
$db  = getDB();
$uid = $_SESSION['user_id'];

$s = $db->prepare("SELECT u.*,s.roll_number,s.branch,s.year FROM users u JOIN students s ON s.user_id=u.id WHERE u.id=?");
$s->execute(array($uid)); $student = $s->fetch();

$stats = $db->prepare("SELECT COUNT(*) total,SUM(status='Pending') pending,SUM(status='Approved') approved,SUM(status='Printed') printed FROM applications WHERE student_id=?");
$stats->execute(array($uid)); $st = $stats->fetch();

$tcStats = $db->prepare("SELECT COUNT(*) total,SUM(status='Pending') pending,SUM(status='Approved') approved FROM tc_applications WHERE student_id=?");
$tcStats->execute(array($uid)); $tc = $tcStats->fetch();

$examStats = $db->prepare("SELECT COUNT(*) total, SUM(status='Pending') pending, SUM(status='Approved') approved, SUM(status='Rejected') rejected FROM exam_applications WHERE student_id=?");
$examStats->execute(array($uid)); $ex = $examStats->fetch();

$recent = $db->prepare("SELECT * FROM applications WHERE student_id=? ORDER BY created_at DESC LIMIT 5");
$recent->execute(array($uid)); $apps = $recent->fetchAll();

$notices = $db->query("SELECT n.*,u.name clerk_name FROM notices n JOIN users u ON u.id=n.created_by WHERE n.is_active=1 ORDER BY n.created_at DESC LIMIT 5")->fetchAll();

$pageTitle = 'Dashboard'; $role = 'student';
include '../includes/header.php';
?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?= h($_GET['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

<!-- Profile Banner -->
<div class="card mb-4" style="background:linear-gradient(135deg,#1a3a6b,#2451a0);border:none;">
  <div class="card-body p-4">
    <div class="d-flex align-items-center flex-wrap gap-3">
      <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,.2);color:#fff;display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:700;">
        <?= strtoupper(substr($student['name'],0,1)) ?>
      </div>
      <div class="flex-grow-1">
        <h4 class="mb-1 text-white"><?= h($student['name']) ?></h4>
        <div class="d-flex flex-wrap gap-3">
          <span class="text-white-50 small"><i class="bi bi-card-text me-1"></i><?= h($student['roll_number']) ?></span>
          <span class="text-white-50 small"><i class="bi bi-building me-1"></i><?= h($student['branch']) ?></span>
          <span class="small" style="color:<?= $student['year']==100?'#fca5a5':'rgba(255,255,255,.7)' ?>">
            <i class="bi bi-calendar3 me-1"></i><strong><?= yearLabel($student['year']) ?></strong>
          </span>
        </div>
      </div>
      <?php if ($student['year'] == 100): ?>
      <div>
        <a href="<?= s(APP_URL.'/student/tc_apply.php') ?>" class="btn btn-gold btn-sm me-2">
          <i class="bi bi-file-earmark-arrow-up me-1"></i>Apply for TC
        </a>
        <span class="badge bg-warning text-dark">Passed Out</span>
      </div>
      <?php else: ?>
      <a href="<?= APP_URL ?>/student/apply.php" class="btn btn-gold">
        <i class="bi bi-file-earmark-plus me-1"></i>Apply Bonafide
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
  <?php
  $cards = array(
    array('Bonafide Total',    $st['total']??0,   'bi-file-earmark',    '#e0e7ff','#3730a3'),
    array('Pending',           $st['pending']??0, 'bi-hourglass-split', '#fef3c7','#92400e'),
    array('Printed',           $st['printed']??0, 'bi-printer',         '#dbeafe','#1e40af'),
    array('Exam Forms',        $ex['total']??0,   'bi-journal-text',    '#dcfce7','#065f46'),
  );
  foreach ($cards as $c): ?>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="d-flex align-items-center gap-3">
        <div class="stat-icon" style="background:<?= $c[3] ?>;color:<?= $c[4] ?>"><i class="bi <?= $c[2] ?>"></i></div>
        <div><div class="stat-label"><?= $c[0] ?></div><div class="stat-value"><?= $c[1] ?></div></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <!-- Recent Bonafide -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        Recent Bonafide Applications
        <a href="<?= APP_URL ?>/student/applications.php" class="btn btn-sm btn-outline-secondary">View All</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($apps)): ?>
        <div class="text-center py-4 text-muted small">No applications yet.</div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead><tr><th>Serial</th><th>Purpose</th><th>Date</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($apps as $a): ?>
            <tr>
              <td><code style="font-size:11px;"><?= h($a['serial_number']) ?></code></td>
              <td class="small"><?= $a['purpose']==='Other'?h($a['other_purpose']):h($a['purpose']) ?></td>
              <td class="text-muted small"><?= date('d M Y',strtotime($a['created_at'])) ?></td>
              <td><span class="sbadge sb-<?= strtolower($a['status']) ?>"><?= $a['status'] ?></span></td>
              <td>
                <?php if ($a['status']==='Printed'): ?>
                <a href="<?= APP_URL ?>/includes/download_certificate.php?type=bonafide&id=<?=$a['id']?>&sid=<?=urlencode(getActiveSid())?>" class="btn btn-sm btn-gold py-1 px-2">
                  <i class="bi bi-download"></i>
                </a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Notice Board -->
  <div class="col-lg-5">
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-journal-check me-2 text-success"></i>My Exam Form Status</span>
        <a href="<?= APP_URL ?>/student/exam_status.php" class="btn btn-sm btn-outline-secondary">View All</a>
      </div>
      <div class="card-body p-0">
        <?php
        $latestExam = $db->prepare("SELECT * FROM exam_applications WHERE student_id=? ORDER BY created_at DESC LIMIT 3");
        $latestExam->execute(array($uid)); $exApps = $latestExam->fetchAll();
        ?>
        <?php if (empty($exApps)): ?>
        <div class="text-center py-4">
          <p class="text-muted small mb-2">No exam forms submitted yet.</p>
          <a href="<?= APP_URL ?>/student/exam_apply.php" class="btn btn-sm btn-app">Apply Now</a>
        </div>
        <?php else: foreach ($exApps as $ea): ?>
        <div class="d-flex align-items-start gap-3 px-3 py-3 border-bottom">
          <div style="width:38px;height:38px;background:#e0e7ff;color:#3730a3;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:16px;">
            <i class="bi bi-journal-text"></i>
          </div>
          <div class="flex-grow-1">
            <div class="d-flex justify-content-between align-items-center">
              <span class="fw-500 small"><?= h($ea['serial_number']) ?></span>
              <span class="sbadge sb-<?= strtolower($ea['status']) ?>"><?= $ea['status'] ?></span>
            </div>
            <div class="small text-muted mt-1">
              <?= h($ea['exam_type']) ?> Exam &nbsp;|&nbsp; <?= date('d M Y', strtotime($ea['created_at'])) ?>
            </div>
            <?php if ($ea['clerk_remark']): ?>
            <div class="small mt-1 p-2 rounded" style="background:#f8fafc;font-style:italic;color:#475569;">
              <i class="bi bi-chat-quote me-1"></i><?= h($ea['clerk_remark']) ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><i class="bi bi-megaphone me-2 text-warning"></i>Notice Board</div>
      <div class="card-body">
        <?php if (empty($notices)): ?>
        <p class="text-muted small text-center py-3">No notices at this time.</p>
        <?php else: foreach ($notices as $n): ?>
        <div class="notice-card">
          <h6><?= h($n['title']) ?></h6>
          <p><?= nl2br(h($n['content'])) ?></p>
          <small class="text-muted" style="font-size:11px;">— <?= h($n['clerk_name']) ?> &nbsp;|&nbsp; <?= date('d M Y',strtotime($n['created_at'])) ?></small>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
