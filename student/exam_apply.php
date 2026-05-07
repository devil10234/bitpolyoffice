<?php
require_once '../includes/auth.php';
requireLogin('student');
$db  = getDB();
$uid = $_SESSION['user_id'];

$s = $db->prepare("SELECT u.*, st.roll_number, st.branch, st.year FROM users u JOIN students st ON st.user_id=u.id WHERE u.id=?");
$s->execute(array($uid)); $student = $s->fetch();

// Semesters based on year (each year = 2 semesters)
$semesterMap = array(
    1 => array('Semester 1','Semester 2'),
    2 => array('Semester 3','Semester 4'),
    3 => array('Semester 5','Semester 6'),
    100 => array('Semester 1','Semester 2','Semester 3','Semester 4','Semester 5','Semester 6'),
);
$semesters = $semesterMap[$student['year']] ?? array('Semester 1','Semester 2');

// Already submitted semesters (Pending or Approved)
$alreadyDone = $db->prepare("SELECT semester FROM exam_applications WHERE student_id=? AND status IN ('Pending','Approved') AND YEAR(created_at)=YEAR(NOW())");
$alreadyDone->execute(array($uid));
$doneList = $alreadyDone->fetchAll(PDO::FETCH_COLUMN);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $examType = $_POST['exam_type'] ?? '';
    $semester = trim($_POST['semester'] ?? '');

    if (!in_array($examType, array('Regular','Back'))) {
        $error = 'Please select a valid exam type.';
    } elseif (!$semester) {
        $error = 'Please select a semester.';
    } elseif (in_array($semester, $doneList)) {
        $error = "You already have a Pending/Approved application for $semester this year.";
    } else {
        $examFile = handleUpload('exam_form_file', 'exam_forms', array('jpg','jpeg','png','pdf'));
        if ($examFile === null)  { $error = 'Exam Form file is required.'; }
        elseif ($examFile === false) { $error = 'Invalid Exam Form. JPG/PNG/PDF, max 5MB.'; }
        else {
            $feeFile = handleUpload('fee_receipt_file', 'fee_receipts', array('jpg','jpeg','png','pdf'));
            if ($feeFile === null)  { @unlink(UPLOAD_DIR.'exam_forms/'.$examFile); $error = 'Fee Receipt is required.'; }
            elseif ($feeFile === false) { @unlink(UPLOAD_DIR.'exam_forms/'.$examFile); $error = 'Invalid Fee Receipt. JPG/PNG/PDF, max 5MB.'; }
            else {
                $serial = generateSerial('EXAM');
                $db->prepare("INSERT INTO exam_applications
                    (serial_number,student_id,student_name,roll_number,branch,year,exam_type,semester,exam_form_file,fee_receipt_file)
                    VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute(array($serial,$uid,$student['name'],$student['roll_number'],$student['branch'],$student['year'],$examType,$semester,$examFile,$feeFile));
                $appId = $db->lastInsertId();
                $db->prepare("INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role) VALUES (?,?,?,?,?,?)")
                ->execute(array($appId,'exam','Exam Form Submitted',$uid,$student['name'],'student'));
                redirect(APP_URL.'/student/exam_status.php',"Exam form for $semester submitted! Serial: $serial");
            }
        }
    }
}

$pageTitle = 'Apply for Exam Form'; $role = 'student';
include '../includes/header.php';
?>

<?php if($error):?>
<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif;?>

<div class="page-header mb-4">
  <h1>Apply for Exam Form</h1>
  <p>Submit your exam form and fee receipt per semester. You can apply for multiple semesters separately.</p>
</div>

<!-- Already submitted this year -->
<?php if (!empty($doneList)): ?>
<div class="alert alert-info mb-4">
  <i class="bi bi-info-circle me-2"></i>
  <strong>Already submitted:</strong> <?= implode(', ', array_map('h', $doneList)) ?>
  — <a href="<?= APP_URL ?>/student/exam_status.php">View Status</a>
</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header"><i class="bi bi-journal-plus me-2"></i>Exam Form Application</div>
      <div class="card-body">

        <!-- Auto-filled info -->
        <div class="p-3 mb-4 rounded-3" style="background:#f0f4ff;border:1px solid #c7d7f9;">
          <p class="mb-2" style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#4b5563;">Your Details (Auto-filled)</p>
          <div class="row g-2">
            <div class="col-sm-6"><label class="form-label" style="font-size:11px;color:#6b7280;">Full Name</label><input type="text" class="form-control form-control-sm field-disabled" value="<?=h($student['name'])?>" disabled></div>
            <div class="col-sm-6"><label class="form-label" style="font-size:11px;color:#6b7280;">Roll Number</label><input type="text" class="form-control form-control-sm field-disabled" value="<?=h($student['roll_number'])?>" disabled></div>
            <div class="col-sm-6"><label class="form-label" style="font-size:11px;color:#6b7280;">Branch</label><input type="text" class="form-control form-control-sm field-disabled" value="<?=h($student['branch'])?>" disabled></div>
            <div class="col-sm-6"><label class="form-label" style="font-size:11px;color:#6b7280;">Year</label><input type="text" class="form-control form-control-sm field-disabled" value="<?=yearLabel($student['year'])?>" disabled></div>
          </div>
        </div>

        <form method="POST" enctype="multipart/form-data">

          <!-- Semester -->
          <div class="mb-4">
            <label class="form-label fw-600">Semester <span class="text-danger">*</span></label>
            <div class="row g-2 mt-1">
              <?php foreach($semesters as $sem):
                $done = in_array($sem, $doneList); ?>
              <div class="col-6 col-sm-4">
                <label class="d-flex align-items-center gap-2 p-3 rounded-3 <?= $done ? 'opacity-50' : '' ?>"
                       style="border:2px solid <?= $done ? '#d1fae5' : '#e2e8f0' ?>;background:<?= $done ? '#f0fdf4' : '#fff' ?>;cursor:<?= $done ? 'not-allowed' : 'pointer' ?>;">
                  <input type="radio" name="semester" value="<?=h($sem)?>"
                         class="form-check-input mt-0"
                         <?= $done ? 'disabled' : '' ?>
                         <?= (!$done && ($_POST['semester']??'')===$sem) ? 'checked' : '' ?>
                         required>
                  <div>
                    <div class="fw-600" style="font-size:13px;"><?=h($sem)?></div>
                    <?php if($done):?><div style="font-size:11px;color:#065f46;">✓ Submitted</div><?php endif;?>
                  </div>
                </label>
              </div>
              <?php endforeach;?>
            </div>
          </div>

          <!-- Exam Type -->
          <div class="mb-4">
            <label class="form-label fw-600">Exam Type <span class="text-danger">*</span></label>
            <div class="d-flex gap-3 mt-1">
              <label class="d-flex align-items-center gap-2 p-3 rounded-3" style="border:2px solid #e2e8f0;flex:1;cursor:pointer;" id="lbl-regular">
                <input type="radio" name="exam_type" value="Regular" class="form-check-input mt-0" required onchange="highlightType()" <?=($_POST['exam_type']??'')==='Regular'?'checked':''?>>
                <div><div class="fw-600" style="font-size:14px;">Regular</div><div class="text-muted" style="font-size:12px;">First attempt</div></div>
              </label>
              <label class="d-flex align-items-center gap-2 p-3 rounded-3" style="border:2px solid #e2e8f0;flex:1;cursor:pointer;" id="lbl-back">
                <input type="radio" name="exam_type" value="Back" class="form-check-input mt-0" onchange="highlightType()" <?=($_POST['exam_type']??'')==='Back'?'checked':''?>>
                <div><div class="fw-600" style="font-size:14px;">Back</div><div class="text-muted" style="font-size:12px;">Re-appear / backlog</div></div>
              </label>
            </div>
          </div>

          <!-- Exam Form Upload -->
          <div class="mb-4">
            <label class="form-label fw-600">Exam Form <span class="text-danger">*</span></label>
            <div class="upload-zone" id="zone-exam" onclick="document.getElementById('exam_form_file').click()">
              <i class="bi bi-file-earmark-arrow-up" style="font-size:28px;color:#94a3b8;"></i>
              <div class="mt-2 fw-500" style="font-size:13.5px;">Click to upload Exam Form</div>
              <div class="text-muted" style="font-size:12px;">JPG, PNG or PDF · Max 5MB</div>
              <div id="exam-file-name" class="mt-2 text-success small fw-500"></div>
            </div>
            <input type="file" id="exam_form_file" name="exam_form_file" accept=".jpg,.jpeg,.png,.pdf" style="display:none;" required onchange="showFileName(this,'exam-file-name','zone-exam')">
          </div>

          <!-- Fee Receipt Upload -->
          <div class="mb-4">
            <label class="form-label fw-600">Fee Paid Receipt <span class="text-danger">*</span></label>
            <div class="upload-zone" id="zone-fee" onclick="document.getElementById('fee_receipt_file').click()">
              <i class="bi bi-receipt" style="font-size:28px;color:#94a3b8;"></i>
              <div class="mt-2 fw-500" style="font-size:13.5px;">Click to upload Fee Receipt</div>
              <div class="text-muted" style="font-size:12px;">JPG, PNG or PDF · Max 5MB</div>
              <div id="fee-file-name" class="mt-2 text-success small fw-500"></div>
            </div>
            <input type="file" id="fee_receipt_file" name="fee_receipt_file" accept=".jpg,.jpeg,.png,.pdf" style="display:none;" required onchange="showFileName(this,'fee-file-name','zone-fee')">
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-app px-4"><i class="bi bi-send me-2"></i>Submit Application</button>
            <a href="<?=APP_URL?>/student/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card mb-4">
      <div class="card-header"><i class="bi bi-info-circle me-2"></i>Semester Guide</div>
      <div class="card-body">
        <?php $pairs = array(1=>'Sem 1 & 2',2=>'Sem 3 & 4',3=>'Sem 5 & 6'); ?>
        <?php foreach($pairs as $y=>$label):?>
        <div class="d-flex align-items-center gap-3 mb-3">
          <div style="width:36px;height:36px;background:#e0e7ff;color:#3730a3;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex-shrink:0;"><?=$y?></div>
          <div><div class="fw-600" style="font-size:13px;"><?=yearLabel($y)?></div><div class="text-muted small"><?=$label?></div></div>
        </div>
        <?php endforeach;?>
        <div class="mt-3 p-3 rounded-3" style="background:#fefce8;border:1px solid #fde68a;">
          <p class="small mb-0" style="color:#92400e;"><i class="bi bi-lightbulb me-1"></i>You can submit one application <strong>per semester</strong>. Each semester requires a separate form and fee receipt.</p>
        </div>
      </div>
    </div>

    <!-- This year's status summary -->
    <?php
    $myApps = $db->prepare("SELECT * FROM exam_applications WHERE student_id=? ORDER BY created_at DESC");
    $myApps->execute(array($uid)); $myAppList = $myApps->fetchAll();
    ?>
    <?php if(!empty($myAppList)):?>
    <div class="card">
      <div class="card-header"><i class="bi bi-list-check me-2"></i>My Submissions</div>
      <div class="card-body p-0">
        <?php foreach($myAppList as $ea):?>
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
          <div>
            <div class="small fw-600"><?=h($ea['semester'] ?: $ea['exam_type'])?></div>
            <div class="text-muted" style="font-size:11px;"><?=date('d M Y',strtotime($ea['created_at']))?></div>
          </div>
          <span class="sbadge sb-<?=strtolower($ea['status'])?>"><?=$ea['status']?></span>
        </div>
        <?php endforeach;?>
      </div>
    </div>
    <?php endif;?>
  </div>
</div>

<style>
.upload-zone{border:2px dashed #cbd5e1;border-radius:10px;padding:28px 20px;text-align:center;cursor:pointer;transition:all .2s;background:#f8fafc;}
.upload-zone:hover{border-color:var(--sidebar);background:#f0f4ff;}
.upload-zone.has-file{border-color:#16a34a;background:#f0fdf4;}
</style>
<script>
function showFileName(input,labelId,zoneId){var l=document.getElementById(labelId);var z=document.getElementById(zoneId);if(input.files&&input.files[0]){l.textContent='✓ '+input.files[0].name;z.classList.add('has-file');}}
function highlightType(){var r=document.querySelector('input[value="Regular"]');var b=document.querySelector('input[value="Back"]');var lr=document.getElementById('lbl-regular');var lb=document.getElementById('lbl-back');if(r&&lr){lr.style.borderColor=r.checked?'#1a3a6b':'#e2e8f0';lr.style.background=r.checked?'#f0f4ff':'#fff';}if(b&&lb){lb.style.borderColor=b.checked?'#1a3a6b':'#e2e8f0';lb.style.background=b.checked?'#f0f4ff':'#fff';}}
window.addEventListener('DOMContentLoaded',highlightType);
</script>

<?php include '../includes/footer.php'; ?>
