<?php
require_once '../includes/auth.php';
requireLogin('clerk');
$db = getDB(); $error = $success = '';
$BRANCHES = array('Computer Engineering','Mechanical Engineering','Civil Engineering','Electrical Engineering','Electronics & Telecommunication','Mining','Food Technology');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']          ?? '');
    $roll        = strtoupper(trim($_POST['roll_number'] ?? ''));
    $branch      = $_POST['branch']             ?? '';
    $year        = (int)($_POST['year']         ?? 0);
    $email       = trim($_POST['email']         ?? '');
    $pass        = $_POST['password']           ?? '';
    // Extra TC fields
    $fatherName  = trim($_POST['father_name']   ?? '');
    $motherName  = trim($_POST['mother_name']   ?? '');
    $dob         = trim($_POST['dob']           ?? '');
    $dobWords    = trim($_POST['dob_in_words']  ?? '');
    $enrollNo    = trim($_POST['enrollment_no'] ?? '');
    $admRegNo    = trim($_POST['admission_reg_no'] ?? '');
    $caste       = trim($_POST['caste']         ?? '');
    $religion    = trim($_POST['religion']      ?? '');
    $nationality = trim($_POST['nationality']   ?? 'INDIAN');
    $placeOfBirth= trim($_POST['place_of_birth']?? '');
    $tahsil      = trim($_POST['tahsil']        ?? '');
    $district    = trim($_POST['district']      ?? '');
    $admDate     = trim($_POST['admission_date']?? '');

    if (!$name || !$roll || !$branch || !in_array($year,array(1,2,3)) || !$email || !$pass) {
        $error = 'All required fields must be filled.';
    } else {
        $chk = $db->prepare("SELECT id FROM users WHERE email=? OR username=?");
        $chk->execute(array($email, strtolower($roll)));
        if ($chk->fetch()) {
            $error = 'Email or roll number already exists.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT, array('cost'=>12));
            $db->prepare("INSERT INTO users (name,username,email,password,role) VALUES (?,?,?,?,'student')")
               ->execute(array($name, strtolower($roll), $email, $hash));
            $uid = $db->lastInsertId();
            $db->prepare("INSERT INTO students (user_id,roll_number,branch,year,father_name,mother_name,dob,dob_in_words,enrollment_no,admission_reg_no,caste,religion,nationality,place_of_birth,tahsil,district,admission_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
               ->execute(array($uid,$roll,$branch,$year,$fatherName,$motherName,$dob?$dob:null,$dobWords,$enrollNo,$admRegNo,$caste,$religion,$nationality,$placeOfBirth,$tahsil,$district,$admDate?$admDate:null));
            $db->prepare("INSERT INTO audit_logs (ref_id,ref_type,action,performed_by,performed_name,performed_role) VALUES (?,?,?,?,?,?)")
               ->execute(array($uid,'student','Student Created',$_SESSION['user_id'],$_SESSION['user_name'],'clerk'));
            $success = "Student '$name' created. Username: ".strtolower($roll);
        }
    }
}

$pageTitle = 'Add Student'; $role = 'clerk';
include '../includes/header.php';
?>

<?php if($success):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($success)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h1>Add New Student</h1><p>Create student account with all certificate details</p></div>
    <a href="<?=APP_URL?>/clerk/dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
  </div>
</div>

<form method="POST">
<div class="row g-4">

  <!-- Login credentials -->
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-person-lock me-2"></i>Login Credentials <span class="text-danger">*</span></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="<?=h($_POST['name']??'')?>" required placeholder="As per certificate">
          </div>
          <div class="col-md-4">
            <label class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" value="<?=h($_POST['email']??'')?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Password <span class="text-danger">*</span></label>
            <input type="text" name="password" class="form-control" placeholder="Min 6 characters" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Roll Number <span class="text-danger">*</span></label>
            <input type="text" name="roll_number" class="form-control" value="<?=h($_POST['roll_number']??'')?>" required style="text-transform:uppercase;" placeholder="e.g. CO001">
            <small class="text-muted">Also used as login username (lowercase)</small>
          </div>
          <div class="col-md-4">
            <label class="form-label">Branch <span class="text-danger">*</span></label>
            <select name="branch" class="form-select" required>
              <option value="">Select Branch</option>
              <?php foreach($BRANCHES as $b):?>
              <option <?=($_POST['branch']??'')===$b?'selected':''?>><?=$b?></option>
              <?php endforeach;?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Year <span class="text-danger">*</span></label>
            <select name="year" class="form-select" required>
              <option value="">Select Year</option>
              <option value="1" <?=($_POST['year']??'')==1?'selected':''?>>1st Year</option>
              <option value="2" <?=($_POST['year']??'')==2?'selected':''?>>2nd Year</option>
              <option value="3" <?=($_POST['year']??'')==3?'selected':''?>>3rd Year</option>
            </select>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Family & identity -->
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-people me-2"></i>Family & Identity Details <span class="text-muted fw-normal small">(for TC & Bonafide)</span></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Father's Name</label>
            <input type="text" name="father_name" class="form-control" value="<?=h($_POST['father_name']??'')?>" placeholder="Mr. ___">
          </div>
          <div class="col-md-4">
            <label class="form-label">Mother's Name</label>
            <input type="text" name="mother_name" class="form-control" value="<?=h($_POST['mother_name']??'')?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Nationality</label>
            <input type="text" name="nationality" class="form-control" value="<?=h($_POST['nationality']??'INDIAN')?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Caste</label>
            <input type="text" name="caste" class="form-control" value="<?=h($_POST['caste']??'')?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Religion</label>
            <input type="text" name="religion" class="form-control" value="<?=h($_POST['religion']??'')?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?=h($_POST['dob']??'')?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">D.O.B. in Words</label>
            <input type="text" name="dob_in_words" class="form-control" value="<?=h($_POST['dob_in_words']??'')?>" placeholder="e.g. Twelfth March Two Thousand...">
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Registration & Address -->
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-card-text me-2"></i>Registration & Address Details <span class="text-muted fw-normal small">(for TC)</span></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">Enrollment No.</label>
            <input type="text" name="enrollment_no" class="form-control" value="<?=h($_POST['enrollment_no']??'')?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Admission Reg. No.</label>
            <input type="text" name="admission_reg_no" class="form-control" value="<?=h($_POST['admission_reg_no']??'')?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Admission Date</label>
            <input type="date" name="admission_date" class="form-control" value="<?=h($_POST['admission_date']??'')?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Place of Birth</label>
            <input type="text" name="place_of_birth" class="form-control" value="<?=h($_POST['place_of_birth']??'')?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Tahsil</label>
            <input type="text" name="tahsil" class="form-control" value="<?=h($_POST['tahsil']??'')?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">District</label>
            <input type="text" name="district" class="form-control" value="<?=h($_POST['district']??'')?>">
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12">
    <div class="p-3 rounded-3" style="background:#f0f4ff;border:1px solid #c7d7f9;">
      <p class="small mb-0" style="color:#3730a3;"><i class="bi bi-info-circle me-1"></i>
        Only <strong>Name, Email, Password, Roll No, Branch, Year</strong> are required. All other fields pre-fill TC & Bonafide certificates — you can also update them later from the student profile.
      </p>
    </div>
    <div class="d-flex gap-2 mt-3">
      <button type="submit" class="btn btn-app px-4"><i class="bi bi-person-check me-2"></i>Create Student</button>
      <a href="<?=APP_URL?>/clerk/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </div>

</div>
</form>

<?php include '../includes/footer.php'; ?>
