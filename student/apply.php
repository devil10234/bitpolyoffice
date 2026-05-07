<?php
require_once '../includes/auth.php';
requireLogin('student');
$db = getDB(); $uid = $_SESSION['user_id'];
if ($_SESSION['year'] == 100) redirect(APP_URL.'/student/dashboard.php','Passed-out students cannot apply for Bonafide.','error');

$s = $db->prepare("SELECT u.*,st.roll_number,st.branch,st.year FROM users u JOIN students st ON st.user_id=u.id WHERE u.id=?");
$s->execute(array($uid)); $student = $s->fetch();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $purpose = $_POST['purpose'] ?? '';
    $other   = trim($_POST['other_purpose'] ?? '');
    $allowed = array('Bank Loan','Scholarship','Passport','Bus Pass','Other');
    if (!in_array($purpose,$allowed)) { $error = 'Select a valid purpose.'; }
    elseif ($purpose==='Other' && !$other) { $error = 'Please specify the purpose.'; }
    else {
        $chk = $db->prepare("SELECT id FROM applications WHERE student_id=? AND status='Pending'");
        $chk->execute(array($uid));
        if ($chk->fetch()) { $error = 'You already have a pending Bonafide application.'; }
        else {
            $serial = generateSerial('BIT');
            $db->prepare("INSERT INTO applications (serial_number,student_id,student_name,roll_number,branch,year,purpose,other_purpose) VALUES (?,?,?,?,?,?,?,?)")
               ->execute(array($serial,$uid,$student['name'],$student['roll_number'],$student['branch'],$student['year'],$purpose,$purpose==='Other'?$other:null));
            $appId = $db->lastInsertId();
            $db->prepare("INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role) VALUES (?,?,?,?,?,?)")
               ->execute(array($appId,'bonafide','Application Submitted',$uid,$student['name'],'student'));
            redirect(APP_URL.'/student/applications.php','Bonafide application submitted!');
        }
    }
}
$pageTitle='Apply for Bonafide Certificate'; $role='student';
include '../includes/header.php';
?>
<?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?= h($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<div class="page-header mb-4"><h1>Apply for Bonafide Certificate</h1><p>Fill below. Student details are auto-filled.</p></div>
<div class="row">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header"><i class="bi bi-file-earmark-text me-2"></i>Bonafide Application Form</div>
      <div class="card-body">
        <div class="p-3 mb-4 rounded-3" style="background:#f0f4ff;">
          <p class="text-muted mb-3" style="font-size:11px;font-weight:600;letter-spacing:.5px;">AUTO-FILLED DETAILS</p>
          <div class="row g-3">
            <div class="col-6"><label class="form-label">Name</label><input type="text" class="form-control field-disabled" value="<?= h($student['name']) ?>" disabled></div>
            <div class="col-6"><label class="form-label">Roll Number</label><input type="text" class="form-control field-disabled" value="<?= h($student['roll_number']) ?>" disabled></div>
            <div class="col-6"><label class="form-label">Branch</label><input type="text" class="form-control field-disabled" value="<?= h($student['branch']) ?>" disabled></div>
            <div class="col-6"><label class="form-label">Year</label><input type="text" class="form-control field-disabled" value="<?= yearLabel($student['year']) ?>" disabled></div>
          </div>
        </div>
        <form method="POST">
          <div class="mb-3">
            <label class="form-label">Purpose <span class="text-danger">*</span></label>
            <select name="purpose" id="purposeSel" class="form-select" required onchange="toggleOther(this.value)">
              <option value="">-- Select Purpose --</option>
              <?php foreach (array('Bank Loan','Scholarship','Passport','Bus Pass','Other') as $p): ?>
              <option value="<?= $p ?>" <?= ($_POST['purpose']??'')===$p?'selected':'' ?>><?= $p ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-4" id="otherDiv" style="display:none;">
            <label class="form-label">Specify Purpose <span class="text-danger">*</span></label>
            <input type="text" name="other_purpose" id="otherFld" class="form-control" placeholder="Enter purpose" value="<?= h($_POST['other_purpose']??'') ?>">
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-app"><i class="bi bi-send me-2"></i>Submit</button>
            <a href="<?= APP_URL ?>/student/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-5 mt-4 mt-lg-0">
    <div class="card">
      <div class="card-header"><i class="bi bi-question-circle me-2"></i>How It Works</div>
      <div class="card-body">
        <?php foreach (array(array('#e0e7ff','#3730a3','1','Submit','Select purpose and submit.'),array('#dcfce7','#065f46','2','Clerk Review','Clerk approves the request.'),array('#fef3c7','#92400e','3','PDF Generated','Certificate is generated by clerk.'),array('#dbeafe','#1e40af','4','Download','Download your certificate.')) as $step): ?>
        <div class="d-flex gap-3 mb-3">
          <div style="width:30px;height:30px;background:<?= $step[0] ?>;color:<?= $step[1] ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;"><?= $step[2] ?></div>
          <div><strong style="font-size:13px;"><?= $step[3] ?></strong><p class="text-muted small mb-0"><?= $step[4] ?></p></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<script>
function toggleOther(v){var d=document.getElementById('otherDiv'),f=document.getElementById('otherFld');if(v==='Other'){d.style.display='block';f.required=true;}else{d.style.display='none';f.required=false;}}
window.addEventListener('DOMContentLoaded',function(){toggleOther(document.getElementById('purposeSel').value);});
</script>
<?php include '../includes/footer.php'; ?>
