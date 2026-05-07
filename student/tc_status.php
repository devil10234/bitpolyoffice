<?php
require_once '../includes/auth.php';
requireLogin('student');
$db  = getDB();
$uid = $_SESSION['user_id'];

$apps = $db->prepare("SELECT * FROM tc_applications WHERE student_id=? ORDER BY created_at DESC");
$apps->execute(array($uid));
$tcApps = $apps->fetchAll();

$pageTitle = 'My TC Applications'; $role = 'student';
include '../includes/header.php';
?>
<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h1>My TC Applications</h1><p>Track the status of your Transfer Certificate requests</p></div>
    <?php if ($_SESSION['year'] == 100): ?>
    <a href="<?= s(APP_URL.'/student/tc_apply.php') ?>" class="btn btn-app"><i class="bi bi-plus-lg me-1"></i>New TC Application</a>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <?php if (empty($tcApps)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-file-earmark-x" style="font-size:48px;opacity:.25;display:block;margin-bottom:12px;"></i>
      <h6>No TC applications yet</h6>
      <p class="small">Apply for your Transfer Certificate above.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Serial No.</th><th>Applied On</th><th>Status</th><th>Remarks</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($tcApps as $a): ?>
        <tr>
          <td><code style="font-size:12px;"><?= h($a['serial_number']) ?></code></td>
          <td class="text-muted small"><?= date('d M Y', strtotime($a['created_at'])) ?></td>
          <td>
            <span class="sbadge sb-<?= strtolower($a['status']) ?>"><?= $a['status'] ?></span>
            <?php if ($a['status']==='Approved' && $a['print_count'] > 0): ?>
            <br><small class="text-muted">Printed <?= $a['print_count'] ?> time(s)</small>
            <?php endif; ?>
          </td>
          <td class="small"><?= $a['remarks'] ? h($a['remarks']) : '<span class="text-muted">—</span>' ?></td>
          <td>
            <?php if ($a['status']==='Approved'): ?>
            <span class="sbadge sb-approved">✅ TC Ready</span>
            <small class="d-block text-muted mt-1" style="font-size:11px;">
              <i class="bi bi-lock-fill me-1"></i>Contact clerk to print
            </small>
            <?php elseif ($a['status']==='Pending'): ?>
            <span class="text-muted small">⏳ Awaiting clerk review</span>
            <?php else: ?>
            <span class="sbadge sb-rejected">❌ Rejected</span>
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

<?php include '../includes/footer.php'; ?>
