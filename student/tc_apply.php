<?php
require_once '../includes/auth.php';
requireLogin('student');

// Only passed-out students can apply TC
if ($_SESSION['year'] != 100) {
    redirect(APP_URL.'/student/dashboard.php','TC application is only for passed-out students.','error');
}

$db  = getDB();
$uid = $_SESSION['user_id'];
$s   = $db->prepare("SELECT u.*,st.roll_number,st.branch,st.year FROM users u JOIN students st ON st.user_id=u.id WHERE u.id=?");
$s->execute(array($uid)); $student = $s->fetch();

$error = '';

// Check existing pending TC
$existing = $db->prepare("SELECT id,status FROM tc_applications WHERE student_id=? AND status='Pending'");
$existing->execute(array($uid));
$hasPending = $existing->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$hasPending) {
    $reason = trim($_POST['reason'] ?? '');

    // Clearance file upload — MANDATORY
    $clearanceFile = handleUpload('clearance_file', 'clearance', array('jpg','jpeg','png','pdf'));
    if ($clearanceFile === null) {
        $error = 'Clearance document is required. Please upload a JPG, PNG, or PDF file.';
    } elseif ($clearanceFile === false) {
        $error = 'Invalid file. Only JPG, PNG, PDF allowed. Max size: 5MB.';
    } else {
        $serial = generateSerial('TC');
        $stmt   = $db->prepare("INSERT INTO tc_applications (serial_number,student_id,student_name,roll_number,branch,reason,clearance_file) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute(array($serial,$uid,$student['name'],$student['roll_number'],$student['branch'],$reason,$clearanceFile));
        $appId = $db->lastInsertId();

        $db->prepare("INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role) VALUES (?,?,?,?,?,?)")
           ->execute(array($appId,'tc','TC Application Submitted',$uid,$student['name'],'student'));

        redirect(APP_URL.'/student/tc_status.php','TC application submitted successfully! Awaiting clerk approval.');
    }
}

$pageTitle = 'Apply for Transfer Certificate'; $role = 'student';
include '../includes/header.php';
?>
<div class="page-header mb-4">
  <h1>Apply for Transfer Certificate</h1>
  <p>Transfer Certificate (TC) is available only for passed-out students.</p>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?= h($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if ($hasPending): ?>
<div class="alert alert-warning">
  <i class="bi bi-hourglass-split me-2"></i>
  You already have a <strong>pending TC application</strong>. Please wait for it to be processed before applying again.
  <a href="<?= APP_URL ?>/student/tc_status.php" class="btn btn-sm btn-warning ms-2">View Status</a>
</div>
<?php else: ?>

<div class="row">
  <div class="col-lg-7">
    <div class="alert alert-info mb-4" style="font-size:13px;">
      <i class="bi bi-info-circle me-2"></i>
      Upload your <strong>Clearance Certificate</strong> (from all departments) as proof. This is mandatory.
    </div>

    <div class="card">
      <div class="card-header"><i class="bi bi-file-earmark-arrow-up me-2"></i>TC Application Form</div>
      <div class="card-body">
        <!-- Auto-filled info -->
        <div class="p-3 mb-4 rounded-3" style="background:#f0f4ff;">
          <p class="text-muted mb-3" style="font-size:11px;font-weight:600;letter-spacing:.5px;">AUTO-FILLED DETAILS</p>
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label">Student Name</label>
              <input type="text" class="form-control field-disabled" value="<?= h($student['name']) ?>" disabled>
            </div>
            <div class="col-6">
              <label class="form-label">Roll Number</label>
              <input type="text" class="form-control field-disabled" value="<?= h($student['roll_number']) ?>" disabled>
            </div>
            <div class="col-12">
              <label class="form-label">Branch</label>
              <input type="text" class="form-control field-disabled" value="<?= h($student['branch']) ?>" disabled>
            </div>
          </div>
        </div>

        <form method="POST" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label">Reason for Leaving <span class="text-muted">(Optional)</span></label>
            <textarea name="reason" class="form-control" rows="3" placeholder="Enter reason for leaving institute..."><?= h($_POST['reason']??'') ?></textarea>
          </div>

          <div class="mb-4">
            <label class="form-label">Clearance Document <span class="text-danger">*</span></label>
            <input type="file" name="clearance_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
            <div class="form-text text-muted">Upload your clearance certificate. Accepted: JPG, PNG, PDF. Max: 5MB.</div>
          </div>

          <div class="alert alert-warning py-2" style="font-size:12px;">
            <i class="bi bi-exclamation-triangle me-1"></i>
            After submission, the TC will be <strong>printed only by the clerk</strong>. Students can only view the application status.
          </div>

          <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-app">
              <i class="bi bi-send me-2"></i>Submit TC Application
            </button>
            <a href="<?= APP_URL ?>/student/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5 mt-4 mt-lg-0">
    <div class="card">
      <div class="card-header"><i class="bi bi-info-circle me-2"></i>TC Process</div>
      <div class="card-body">
        <?php foreach (array(
          array('#e0e7ff','#3730a3','1','Submit Application','Upload clearance doc and submit.'),
          array('#dcfce7','#065f46','2','Clerk Approval','Clerk reviews your application.'),
          array('#fdf4ff','#6b21a8','3','TC Generated','Clerk generates and prints TC.'),
          array('#fef3c7','#92400e','4','View Status','You can track status in "My TC Status".'),
        ) as $step): ?>
        <div class="d-flex gap-3 mb-3">
          <div style="width:30px;height:30px;background:<?= $step[0] ?>;color:<?= $step[1] ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;"><?= $step[2] ?></div>
          <div>
            <strong style="font-size:13px;"><?= $step[3] ?></strong>
            <p class="text-muted small mb-0"><?= $step[4] ?></p>
          </div>
        </div>
        <?php endforeach; ?>
        <div class="alert alert-danger py-2 mt-2 mb-0" style="font-size:12px;">
          <i class="bi bi-lock me-1"></i>Students <strong>cannot print TC</strong>. Only clerk can print.
        </div>
      </div>
    </div>
  </div>
</div>

<?php endif; ?>
<?php include '../includes/footer.php'; ?>
