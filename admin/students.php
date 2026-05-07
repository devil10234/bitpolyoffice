<?php
require_once '../includes/auth.php';
requireLogin('admin');
$db=getDB(); $error=$success='';
$BRANCHES=array('Computer Engineering','Mechanical Engineering','Civil Engineering','Electrical Engineering','Electronics & Telecommunication','Mining','Food Technology');

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';

    // ── Add Student ─────────────────────────────────────────
    if($act==='add_student'){
        $name=trim($_POST['name']??''); $roll=strtoupper(trim($_POST['roll_number']??''));
        $branch=$_POST['branch']??''; $year=(int)($_POST['year']??0);
        $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
        if(!$name||!$roll||!$branch||!in_array($year,array(1,2,3))||!$email||!$pass){$error='All fields required.';}
        else{
            $chk=$db->prepare("SELECT id FROM users WHERE email=? OR username=?");
            $chk->execute(array($email,strtolower($roll)));
            if($chk->fetch()){$error='Email or roll number already exists.';}
            else{
                $hash=password_hash($pass,PASSWORD_BCRYPT,array('cost'=>12));
                $db->prepare("INSERT INTO users (name,username,email,password,role) VALUES (?,?,?,?,'student')")->execute(array($name,strtolower($roll),$email,$hash));
                $uid=$db->lastInsertId();
                $db->prepare("INSERT INTO students (user_id,roll_number,branch,year) VALUES (?,?,?,?)")->execute(array($uid,$roll,$branch,$year));
                $success="Student '$name' created. Username: ".strtolower($roll);
            }
        }
    }

    // ── Edit Student (full profile) ─────────────────────────
    if($act==='edit_student'){
        $sid=(int)($_POST['student_id']??0);
        $name=trim($_POST['name']??''); $email=trim($_POST['email']??'');
        $branch=$_POST['branch']??''; $year=(int)($_POST['year']??1);
        if(!$name||!$email||!$branch){$error='Name, email and branch required.';}
        else{
            $db->prepare("UPDATE users SET name=?,email=? WHERE id=?")->execute(array($name,$email,$sid));
            $db->prepare("UPDATE students SET branch=?,year=?,
                father_name=?,mother_name=?,caste=?,religion=?,nationality=?,enrollment_no=?,
                date_of_birth=?,dob_in_words=?,place_of_birth=?,tahsil=?,district=?,
                admission_reg_no=?,discharge_no=?,leaving_reason=?,held_in=?,fee_status=?,
                class_from=?,class_till=?
                WHERE user_id=?")->execute(array(
                $branch,$year,
                trim($_POST['father_name']??''), trim($_POST['mother_name']??''),
                trim($_POST['caste']??''),       trim($_POST['religion']??''),
                trim($_POST['nationality']??'INDIAN'), trim($_POST['enrollment_no']??''),
                $_POST['date_of_birth']??null,   trim($_POST['dob_in_words']??''),
                trim($_POST['place_of_birth']??''), trim($_POST['tahsil']??''),
                trim($_POST['district']??''),     trim($_POST['admission_reg_no']??''),
                trim($_POST['discharge_no']??''), trim($_POST['leaving_reason']??''),
                trim($_POST['held_in']??''),      trim($_POST['fee_status']??''),
                trim($_POST['class_from']??''),   trim($_POST['class_till']??''),
                $sid
            ));
            addNotification($sid,"Your profile has been updated by the administration.",'info');
            $success="Student profile updated successfully.";
        }
    }

    // ── Update Year ─────────────────────────────────────────
    if($act==='update_year'){
        $sid=(int)$_POST['student_id']; $year=(int)$_POST['new_year'];
        if(!in_array($year,array(1,2,3,100))){$error='Invalid year.';}
        else{
            $db->prepare("UPDATE students SET year=? WHERE user_id=?")->execute(array($year,$sid));
            addNotification($sid,"Your academic year has been updated to: ".yearLabel($year).".",$year==100?'warning':'info');
            $success='Year updated to '.yearLabel($year).'.';
        }
    }

    // ── Toggle Active ───────────────────────────────────────
    if($act==='toggle'){
        $sid=(int)$_POST['student_id'];
        $db->prepare("UPDATE users SET is_active=1-is_active WHERE id=?")->execute(array($sid));
        $success='Status updated.';
    }
}

$search=trim($_GET['search']??''); $yf=trim($_GET['year']??''); $bf=trim($_GET['branch']??'');
$where=array("u.role='student'"); $params=array();
if($search){$where[]='(u.name LIKE ? OR s.roll_number LIKE ? OR u.email LIKE ?)';$params=array_merge($params,array("%$search%","%$search%","%$search%"));}
if($yf){$where[]='s.year=?';$params[]=$yf;}
if($bf){$where[]='s.branch=?';$params[]=$bf;}
$stmt=$db->prepare("SELECT u.*,s.roll_number,s.branch,s.year,s.id AS student_row_id,
    s.father_name,s.mother_name,s.caste,s.religion,s.nationality,s.enrollment_no,
    s.date_of_birth,s.dob_in_words,s.place_of_birth,s.tahsil,s.district,
    s.admission_reg_no,s.discharge_no,s.leaving_reason,s.held_in,s.fee_status,
    s.class_from,s.class_till
    FROM users u JOIN students s ON s.user_id=u.id WHERE ".implode(' AND ',$where)." ORDER BY u.created_at DESC");
$stmt->execute($params); $students=$stmt->fetchAll();

$pageTitle='Manage Students'; $role='admin';
include '../includes/header.php';
?>
<?php if($success):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($success)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h1>Manage Students</h1><p>Create, edit and manage student accounts and profiles</p></div>
    <button class="btn btn-app" data-bs-toggle="modal" data-bs-target="#addStudentModal"><i class="bi bi-person-plus me-1"></i>Add Student</button>
  </div>
</div>

<!-- Filters -->
<div class="card mb-3"><div class="card-body py-3">
  <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
    <input type="hidden" name="sid" value="<?=getActiveSid()?>">
    <div><input type="text" name="search" class="form-control form-control-sm" placeholder="Name, roll, email..." value="<?=h($search)?>"></div>
    <div><select name="year" class="form-select form-select-sm"><option value="">All Years</option><?php foreach(array(1=>'1st Year',2=>'2nd Year',3=>'3rd Year',100=>'Passed Out') as $y=>$l):?><option value="<?=$y?>" <?=$yf==$y?'selected':''?>><?=$l?></option><?php endforeach;?></select></div>
    <div><select name="branch" class="form-select form-select-sm"><option value="">All Branches</option><?php foreach($BRANCHES as $b):?><option <?=$bf===$b?'selected':''?>><?=$b?></option><?php endforeach;?></select></div>
    <button type="submit" class="btn btn-sm btn-app"><i class="bi bi-funnel"></i></button>
    <?php if($search||$yf||$bf):?><a href="<?=withSid('?')?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a><?php endif;?>
  </form>
</div></div>

<!-- Table -->
<div class="card"><div class="card-body p-0">
  <?php if(empty($students)):?><div class="text-center py-5 text-muted"><i class="bi bi-people" style="font-size:42px;display:block;margin-bottom:10px;"></i><h6>No students found</h6></div>
  <?php else:?>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Name</th><th>Roll No</th><th>Branch</th><th>Year</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($students as $s):?>
      <tr>
        <td><div class="fw-600 small"><?=h($s['name'])?></div><div class="text-muted" style="font-size:11px;"><?=h($s['father_name']?'S/D of '.$s['father_name']:'')?></div></td>
        <td><code class="small"><?=h($s['roll_number'])?></code></td>
        <td class="small"><?=h($s['branch'])?></td>
        <td><span class="sbadge <?=$s['year']==100?'sb-passout':('sb-year'.$s['year'])?>"><?=yearLabel($s['year'])?></span></td>
        <td class="text-muted small"><?=h($s['email'])?></td>
        <td><span class="sbadge <?=$s['is_active']?'sb-active':'sb-inactive'?>"> <?=$s['is_active']?'Active':'Inactive'?></span></td>
        <td>
          <div class="d-flex gap-1">
            <button class="btn btn-sm btn-app" data-bs-toggle="modal" data-bs-target="#editStudentModal"
              data-id="<?=$s['id']?>" data-name="<?=h($s['name'])?>" data-email="<?=h($s['email'])?>"
              data-roll="<?=h($s['roll_number'])?>" data-branch="<?=h($s['branch'])?>" data-year="<?=$s['year']?>"
              data-father="<?=h($s['father_name']??'')?>" data-mother="<?=h($s['mother_name']??'')?>"
              data-caste="<?=h($s['caste']??'')?>" data-religion="<?=h($s['religion']??'')?>"
              data-nationality="<?=h($s['nationality']??'INDIAN')?>" data-enrollment="<?=h($s['enrollment_no']??'')?>"
              data-dob="<?=h($s['date_of_birth']??'')?>" data-dobwords="<?=h($s['dob_in_words']??'')?>"
              data-placebirth="<?=h($s['place_of_birth']??'')?>" data-tahsil="<?=h($s['tahsil']??'')?>"
              data-district="<?=h($s['district']??'')?>" data-admreg="<?=h($s['admission_reg_no']??'')?>"
              data-discharge="<?=h($s['discharge_no']??'')?>" data-leaving="<?=h($s['leaving_reason']??'')?>"
              data-heldin="<?=h($s['held_in']??'')?>" data-feestatus="<?=h($s['fee_status']??'')?>"
              data-classfrom="<?=h($s['class_from']??'')?>" data-classtill="<?=h($s['class_till']??'')?>">
              <i class="bi bi-pencil-square"></i> Edit
            </button>
            <form method="POST" class="d-inline" onsubmit="return confirm('Toggle status?')">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="student_id" value="<?=$s['id']?>">
              <button type="submit" class="btn btn-sm" style="background:<?=$s['is_active']?'#fee2e2':'#dcfce7'?>;color:<?=$s['is_active']?'#991b1b':'#065f46'?>;">
                <i class="bi <?=$s['is_active']?'bi-slash-circle':'bi-check-circle'?>"></i>
              </button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php endif;?>
</div></div>

<!-- ─── ADD STUDENT MODAL ─── -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content border-0 shadow">
    <div class="modal-header"><h5 class="modal-title fw-600"><i class="bi bi-person-plus me-2"></i>Add New Student</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><input type="hidden" name="action" value="add_student">
      <div class="modal-body row g-3">
        <div class="col-md-6"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Roll Number *</label><input type="text" name="roll_number" class="form-control" required style="text-transform:uppercase;"></div>
        <div class="col-md-6"><label class="form-label">Branch *</label><select name="branch" class="form-select" required><option value="">Select Branch</option><?php foreach($BRANCHES as $b):?><option><?=$b?></option><?php endforeach;?></select></div>
        <div class="col-md-6"><label class="form-label">Year *</label><select name="year" class="form-select" required><option value="1">1st Year</option><option value="2">2nd Year</option><option value="3">3rd Year</option></select></div>
        <div class="col-md-6"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Password *</label><input type="text" name="password" class="form-control" required placeholder="Min 6 characters"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-app">Create Student</button></div>
    </form>
  </div></div>
</div>

<!-- ─── EDIT STUDENT MODAL (full profile) ─── -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
  <div class="modal-dialog modal-xl"><div class="modal-content border-0 shadow">
    <div class="modal-header bg-light"><h5 class="modal-title fw-600"><i class="bi bi-pencil-square me-2"></i>Edit Student Profile</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><input type="hidden" name="action" value="edit_student"><input type="hidden" name="student_id" id="es_id">
      <div class="modal-body">
        <!-- Section: Basic -->
        <div class="p-3 mb-3 rounded-3" style="background:#f0f4ff;border:1px solid #c7d7f9;">
          <div class="fw-700 mb-3" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#1a3a6b;"><i class="bi bi-person me-1"></i>Basic Information</div>
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Full Name *</label><input type="text" name="name" id="es_name" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Email *</label><input type="email" name="email" id="es_email" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label">Branch *</label>
              <select name="branch" id="es_branch" class="form-select" required>
                <?php foreach($BRANCHES as $b):?><option><?=$b?></option><?php endforeach;?>
              </select>
            </div>
            <div class="col-md-2"><label class="form-label">Year *</label>
              <select name="year" id="es_year" class="form-select" required>
                <option value="1">1st Year</option><option value="2">2nd Year</option><option value="3">3rd Year</option><option value="100">Passed Out</option>
              </select>
            </div>
          </div>
        </div>
        <!-- Section: Personal -->
        <div class="p-3 mb-3 rounded-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">
          <div class="fw-700 mb-3" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#065f46;"><i class="bi bi-people me-1"></i>Personal Details</div>
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Father's Name</label><input type="text" name="father_name" id="es_father" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Mother's Name</label><input type="text" name="mother_name" id="es_mother" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" id="es_dob" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">DOB in Words</label><input type="text" name="dob_in_words" id="es_dobwords" class="form-control" placeholder="e.g. Fifteen March Two Thousand Five"></div>
            <div class="col-md-3"><label class="form-label">Caste</label><input type="text" name="caste" id="es_caste" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Religion</label><input type="text" name="religion" id="es_religion" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Nationality</label><input type="text" name="nationality" id="es_nationality" class="form-control" value="INDIAN"></div>
            <div class="col-md-4"><label class="form-label">Enrollment Number</label><input type="text" name="enrollment_no" id="es_enrollment" class="form-control"></div>
          </div>
        </div>
        <!-- Section: Address -->
        <div class="p-3 mb-3 rounded-3" style="background:#fffbeb;border:1px solid #fde68a;">
          <div class="fw-700 mb-3" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#92400e;"><i class="bi bi-geo-alt me-1"></i>Address & Birth Details (Admin Only)</div>
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Place of Birth</label><input type="text" name="place_of_birth" id="es_placebirth" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Tahsil</label><input type="text" name="tahsil" id="es_tahsil" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">District</label><input type="text" name="district" id="es_district" class="form-control"></div>
          </div>
        </div>
        <!-- Section: Academic -->
        <div class="p-3 rounded-3" style="background:#fdf4ff;border:1px solid #e9d5ff;">
          <div class="fw-700 mb-3" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#6b21a8;"><i class="bi bi-mortarboard me-1"></i>Academic Records (Admin Only)</div>
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Admission Regd No.</label><input type="text" name="admission_reg_no" id="es_admreg" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Discharge No.</label><input type="text" name="discharge_no" id="es_discharge" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Held In (March/October)</label><input type="text" name="held_in" id="es_heldin" class="form-control" placeholder="March 2024"></div>
            <div class="col-md-6"><label class="form-label">Class From</label><input type="text" name="class_from" id="es_classfrom" class="form-control" placeholder="e.g. 2022"></div>
            <div class="col-md-6"><label class="form-label">Class Till</label><input type="text" name="class_till" id="es_classtill" class="form-control" placeholder="e.g. 2025"></div>
            <div class="col-md-6"><label class="form-label">Leaving Reason</label><textarea name="leaving_reason" id="es_leaving" class="form-control" rows="2"></textarea></div>
            <div class="col-md-6"><label class="form-label">Fee Status (paid till)</label><input type="text" name="fee_status" id="es_feestatus" class="form-control" placeholder="e.g. March 2025"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-app"><i class="bi bi-save me-1"></i>Save Changes</button></div>
    </form>
  </div></div>
</div>

<script>
document.getElementById('editStudentModal').addEventListener('show.bs.modal',function(e){
  var b=e.relatedTarget;
  var d=function(id,key){var el=document.getElementById(id);if(el)el.value=b.dataset[key]||'';};
  d('es_id','id'); d('es_name','name'); d('es_email','email');
  d('es_branch','branch'); d('es_year','year');
  d('es_father','father'); d('es_mother','mother');
  d('es_caste','caste'); d('es_religion','religion');
  d('es_nationality','nationality'); d('es_enrollment','enrollment');
  d('es_dob','dob'); d('es_dobwords','dobwords');
  d('es_placebirth','placebirth'); d('es_tahsil','tahsil'); d('es_district','district');
  d('es_admreg','admreg'); d('es_discharge','discharge');
  d('es_leaving','leaving'); d('es_heldin','heldin'); d('es_feestatus','feestatus');
  d('es_classfrom','classfrom'); d('es_classtill','classtill');
});
</script>
<?php include '../includes/footer.php'; ?>
