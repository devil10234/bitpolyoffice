<?php
require_once '../includes/auth.php';
requireLogin('admin');
$db=getDB(); $error=$success='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    if($act==='add_clerk'){
        $name=trim($_POST['name']??''); $uname=strtolower(trim($_POST['username']??''));
        $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
        if(!$name||!$uname||!$email||!$pass){$error='All fields required.';}
        else{
            $chk=$db->prepare("SELECT id FROM users WHERE email=? OR username=?");
            $chk->execute(array($email,$uname));
            if($chk->fetch()){$error='Email or username already exists.';}
            else{
                $hash=password_hash($pass,PASSWORD_BCRYPT,array('cost'=>12));
                $db->prepare("INSERT INTO users (name,username,email,password,role) VALUES (?,?,?,?,'clerk')")->execute(array($name,$uname,$email,$hash));
                $success="Clerk '$name' created.";
            }
        }
    }
    if($act==='edit_clerk'){
        $cid=(int)($_POST['clerk_id']??0);
        $name=trim($_POST['name']??''); $email=trim($_POST['email']??'');
        if(!$name||!$email){$error='Name and email required.';}
        else{
            $db->prepare("UPDATE users SET name=?,email=? WHERE id=? AND role='clerk'")->execute(array($name,$email,$cid));
            if(!empty($_POST['new_password'])){
                $hash=password_hash($_POST['new_password'],PASSWORD_BCRYPT,array('cost'=>12));
                $db->prepare("UPDATE users SET password=? WHERE id=?")->execute(array($hash,$cid));
            }
            $success="Clerk updated.";
        }
    }
    if($act==='toggle'){
        $db->prepare("UPDATE users SET is_active=1-is_active WHERE id=? AND role='clerk'")->execute(array((int)$_POST['clerk_id']));
        $success='Status updated.';
    }
}

$clerks=$db->query("SELECT * FROM users WHERE role='clerk' ORDER BY created_at DESC")->fetchAll();
$pageTitle='Manage Clerks'; $role='admin';
include '../includes/header.php';
?>
<?php if($success):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($success)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h1>Manage Clerks</h1><p>Create and edit clerk accounts</p></div>
    <button class="btn btn-app" data-bs-toggle="modal" data-bs-target="#addClerkModal"><i class="bi bi-person-plus me-1"></i>Add Clerk</button>
  </div>
</div>

<div class="card"><div class="card-body p-0">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($clerks as $c):?>
      <tr>
        <td class="fw-600 small"><?=h($c['name'])?></td>
        <td><code class="small"><?=h($c['username'])?></code></td>
        <td class="text-muted small"><?=h($c['email'])?></td>
        <td><span class="sbadge <?=$c['is_active']?'sb-active':'sb-inactive'?>"><?=$c['is_active']?'Active':'Inactive'?></span></td>
        <td class="text-muted small"><?=date('d M Y',strtotime($c['created_at']))?></td>
        <td>
          <div class="d-flex gap-1">
            <button class="btn btn-sm btn-app" data-bs-toggle="modal" data-bs-target="#editClerkModal"
              data-id="<?=$c['id']?>" data-name="<?=h($c['name'])?>" data-email="<?=h($c['email'])?>">
              <i class="bi bi-pencil"></i> Edit
            </button>
            <form method="POST" class="d-inline" onsubmit="return confirm('Toggle status?')">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="clerk_id" value="<?=$c['id']?>">
              <button type="submit" class="btn btn-sm" style="background:<?=$c['is_active']?'#fee2e2':'#dcfce7'?>;color:<?=$c['is_active']?'#991b1b':'#065f46'?>;">
                <i class="bi <?=$c['is_active']?'bi-slash-circle':'bi-check-circle'?>"></i>
              </button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
</div></div>

<!-- Add Clerk Modal -->
<div class="modal fade" id="addClerkModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content border-0 shadow">
    <div class="modal-header"><h5 class="modal-title fw-600">Add New Clerk</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><input type="hidden" name="action" value="add_clerk">
      <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="col-6"><label class="form-label">Username *</label><input type="text" name="username" class="form-control" required></div>
        <div class="col-6"><label class="form-label">Password *</label><input type="text" name="password" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-app">Create Clerk</button></div>
    </form>
  </div></div>
</div>

<!-- Edit Clerk Modal -->
<div class="modal fade" id="editClerkModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content border-0 shadow">
    <div class="modal-header"><h5 class="modal-title fw-600"><i class="bi bi-pencil me-2"></i>Edit Clerk</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><input type="hidden" name="action" value="edit_clerk"><input type="hidden" name="clerk_id" id="ec_id">
      <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label">Full Name *</label><input type="text" name="name" id="ec_name" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Email *</label><input type="email" name="email" id="ec_email" class="form-control" required></div>
        <div class="col-12">
          <label class="form-label">New Password <span class="text-muted">(leave blank to keep current)</span></label>
          <input type="text" name="new_password" class="form-control" placeholder="Enter new password to change">
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-app">Save Changes</button></div>
    </form>
  </div></div>
</div>
<script>
document.getElementById('editClerkModal').addEventListener('show.bs.modal',function(e){
  var b=e.relatedTarget;
  document.getElementById('ec_id').value=b.dataset.id;
  document.getElementById('ec_name').value=b.dataset.name;
  document.getElementById('ec_email').value=b.dataset.email;
});
</script>
<?php include '../includes/footer.php'; ?>
