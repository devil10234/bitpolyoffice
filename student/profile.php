<?php
require_once '../includes/auth.php';
requireLogin('student');
$db  = getDB();
$uid = $_SESSION['user_id'];

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Students can only edit personal fields — NOT admin-only fields
    $father   = trim($_POST['father_name']   ?? '');
    $mother   = trim($_POST['mother_name']   ?? '');
    $caste    = trim($_POST['caste']         ?? '');
    $religion = trim($_POST['religion']      ?? '');
    $nat      = trim($_POST['nationality']   ?? 'INDIAN');
    $enrollNo = trim($_POST['enrollment_no'] ?? '');
    $dob      = $_POST['date_of_birth']      ?? null;
    $dobWords = trim($_POST['dob_in_words']  ?? '');

    if ($dob === '') $dob = null;

    $db->prepare("UPDATE students SET father_name=?,mother_name=?,caste=?,religion=?,nationality=?,enrollment_no=?,date_of_birth=?,dob_in_words=? WHERE user_id=?")
    ->execute(array($father,$mother,$caste,$religion,$nat,$enrollNo,$dob,$dobWords,$uid));

    $success = 'Profile updated successfully.';
}

// Load full profile
$s = $db->prepare("SELECT u.*,st.* FROM users u JOIN students st ON st.user_id=u.id WHERE u.id=?");
$s->execute(array($uid)); $p = $s->fetch();

$pageTitle = 'My Profile'; $role = 'student';
include '../includes/header.php';
?>

<?php if($success):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($success)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4">
  <h1>My Profile</h1>
  <p>Update your personal details. Academic records are managed by administration.</p>
</div>

<div class="row g-4">
  <!-- Editable personal section -->
  <div class="col-lg-7">
    <div class="card mb-4">
      <div class="card-header"><i class="bi bi-person-fill me-2 text-primary"></i>Personal Information <span class="badge ms-2" style="background:#dcfce7;color:#065f46;font-size:11px;">You Can Edit</span></div>
      <div class="card-body">
        <form method="POST">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Father's Name</label>
              <input type="text" name="father_name" class="form-control" value="<?=h($p['father_name']??'')?>" placeholder="Enter father's full name">
            </div>
            <div class="col-md-6">
              <label class="form-label">Mother's Name</label>
              <input type="text" name="mother_name" class="form-control" value="<?=h($p['mother_name']??'')?>" placeholder="Enter mother's full name">
            </div>
            <div class="col-md-6">
              <label class="form-label">Date of Birth</label>
              <input type="date" name="date_of_birth" class="form-control" value="<?=h($p['date_of_birth']??'')?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">DOB in Words</label>
              <input type="text" name="dob_in_words" class="form-control" value="<?=h($p['dob_in_words']??'')?>" placeholder="e.g. Fifteen March Two Thousand Five">
            </div>
            <div class="col-md-4">
              <label class="form-label">Caste</label>
              <input type="text" name="caste" class="form-control" value="<?=h($p['caste']??'')?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Religion</label>
              <input type="text" name="religion" class="form-control" value="<?=h($p['religion']??'')?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Nationality</label>
              <input type="text" name="nationality" class="form-control" value="<?=h($p['nationality']??'INDIAN')?>">
            </div>
            <div class="col-md-12">
              <label class="form-label">Enrollment Number</label>
              <input type="text" name="enrollment_no" class="form-control" value="<?=h($p['enrollment_no']??'')?>" placeholder="MSBTE Enrollment Number">
            </div>
          </div>
          <div class="mt-4">
            <button type="submit" class="btn btn-app px-4"><i class="bi bi-save me-2"></i>Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Read-only info panel -->
  <div class="col-lg-5">
    <!-- Account info -->
    <div class="card mb-4">
      <div class="card-header"><i class="bi bi-person-badge me-2 text-primary"></i>Account Details</div>
      <div class="card-body">
        <div class="mb-3">
          <div class="text-muted small mb-1">Full Name</div>
          <div class="fw-600"><?=h($p['name'])?></div>
        </div>
        <div class="mb-3">
          <div class="text-muted small mb-1">Email</div>
          <div><?=h($p['email'])?></div>
        </div>
        <div class="mb-3">
          <div class="text-muted small mb-1">Roll Number</div>
          <code><?=h($p['roll_number'])?></code>
        </div>
        <div class="mb-3">
          <div class="text-muted small mb-1">Branch</div>
          <div><?=h($p['branch'])?></div>
        </div>
        <div>
          <div class="text-muted small mb-1">Year</div>
          <span class="sbadge <?=$p['year']==100?'sb-passout':('sb-year'.$p['year'])?>"><?=yearLabel($p['year'])?></span>
        </div>
      </div>
    </div>

    <!-- Admin-only fields (read-only for student) -->
    <div class="card">
      <div class="card-header">
        <i class="bi bi-shield-lock me-2 text-warning"></i>Academic Records
        <span class="badge ms-2" style="background:#fef3c7;color:#92400e;font-size:11px;">Admin/Clerk Edit Only</span>
      </div>
      <div class="card-body">
        <?php
        $adminFields = array(
          array('Place of Birth',       $p['place_of_birth']   ?? ''),
          array('Tahsil',               $p['tahsil']           ?? ''),
          array('District',             $p['district']         ?? ''),
          array('Admission Regd. No.',  $p['admission_reg_no'] ?? ''),
          array('Discharge No.',        $p['discharge_no']     ?? ''),
          array('Class From',           $p['class_from']       ?? ''),
          array('Class Till',           $p['class_till']       ?? ''),
          array('Held In',              $p['held_in']          ?? ''),
          array('Leaving Reason',       $p['leaving_reason']   ?? ''),
          array('Fee Status',           $p['fee_status']       ?? ''),
        );
        foreach($adminFields as $f):
        ?>
        <div class="d-flex justify-content-between align-items-start mb-2 pb-2 border-bottom">
          <div class="text-muted small"><?=h($f[0])?></div>
          <div class="small fw-500 text-end" style="max-width:60%;"><?= $f[1] ? h($f[1]) : '<span class="text-muted" style="font-size:11px;">Not set</span>' ?></div>
        </div>
        <?php endforeach;?>
        <p class="text-muted small mb-0 mt-3"><i class="bi bi-info-circle me-1"></i>Contact administration to update these records.</p>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
