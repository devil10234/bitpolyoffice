<?php
require_once '../includes/auth.php';
requireLogin('admin');
$db=getDB(); $success=$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    if($act==='reset'){
        $uid=(int)($_POST['user_id']??0);
        $newpwd=trim($_POST['new_password']??'');
        if(strlen($newpwd)<6){$error='Password must be at least 6 characters.';}
        else{
            $hash=password_hash($newpwd,PASSWORD_BCRYPT,array('cost'=>12));
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute(array($hash,$uid));
            $success='Password reset successfully!';
        }
    }
}

$search=trim($_GET['search']??'');
$role_f=trim($_GET['role']??'');
$where=array('id > 0');$params=array();
if($search){$where[]='(name LIKE ? OR username LIKE ? OR email LIKE ?)';$params=array_merge($params,array("%$search%","%$search%","%$search%"));}
if($role_f){$where[]='role=?';$params[]=$role_f;}
$wstr=implode(' AND ',$where);
$stmt=$db->prepare("SELECT id,name,username,email,role,is_active,created_at FROM users WHERE $wstr ORDER BY role,name");
$stmt->execute($params); $users=$stmt->fetchAll();

$pageTitle='User Passwords'; $role='admin';
include '../includes/header.php';
?>
<?php if($success):?><div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?=h($success)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i><?=h($error)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="page-header mb-4">
  <h1>User Password Management</h1>
  <p>Reset passwords for any user. Passwords are stored securely using bcrypt hashing.</p>
</div>

<div class="alert alert-info mb-4" style="font-size:13px;">
  <i class="bi bi-shield-lock me-2"></i>
  <strong>Security Note:</strong> Passwords are hashed and cannot be viewed in plain text. You can only <strong>reset</strong> a user's password. For security, inform users of their new password through a secure channel.
</div>

<div class="card mb-3"><div class="card-body py-3">
  <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
    <input type="hidden" name="sid" value="<?=getActiveSid()?>">
    <div><select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">All Roles</option>
      <?php foreach(array('admin','clerk','student') as $r):?><option <?=$role_f===$r?'selected':''?>><?=$r?></option><?php endforeach;?>
    </select></div>
    <div class="flex-grow-1"><input type="text" name="search" class="form-control form-control-sm" placeholder="Name, username, email..." value="<?=h($search)?>"></div>
    <button type="submit" class="btn btn-sm btn-app"><i class="bi bi-search"></i></button>
  </form>
</div></div>

<div class="card"><div class="card-body p-0">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach($users as $u):?>
      <tr>
        <td>
          <div class="d-flex align-items-center gap-2">
            <div style="width:30px;height:30px;border-radius:50%;background:#e0e7ff;color:#3730a3;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;flex-shrink:0;"><?=strtoupper(substr($u['name'],0,1))?></div>
            <div><div class="fw-500 small"><?=h($u['name'])?></div><small class="text-muted"><?=h($u['email'])?></small></div>
          </div>
        </td>
        <td><code class="small"><?=h($u['username'])?></code></td>
        <td><span class="sbadge" style="background:#e0e7ff;color:#3730a3;"><?=ucfirst($u['role'])?></span></td>
        <td><span class="sbadge <?=$u['is_active']?'sb-active':'sb-inactive'?>"><?=$u['is_active']?'Active':'Inactive'?></span></td>
        <td>
          <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#resetModal"
            data-id="<?=$u['id']?>" data-name="<?=h($u['name'])?>" data-username="<?=h($u['username'])?>">
            <i class="bi bi-key me-1"></i>Reset Password
          </button>
        </td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
</div></div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content border-0 shadow">
      <div class="modal-header"><h5 class="modal-title fw-600"><i class="bi bi-key me-2"></i>Reset Password</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="reset">
        <input type="hidden" name="user_id" id="resetUid">
        <div class="modal-body">
          <p class="text-muted small mb-3">Resetting password for: <strong id="resetUserName"></strong> (<span id="resetUsername"></span>)</p>
          <label class="form-label">New Password <span class="text-danger">*</span></label>
          <input type="text" name="new_password" class="form-control" required placeholder="Min 6 characters" minlength="6">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-app"><i class="bi bi-check2 me-1"></i>Reset</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('resetModal').addEventListener('show.bs.modal',function(e){
  var btn=e.relatedTarget;
  document.getElementById('resetUid').value=btn.dataset.id;
  document.getElementById('resetUserName').textContent=btn.dataset.name;
  document.getElementById('resetUsername').textContent=btn.dataset.username;
});
</script>

<?php include '../includes/footer.php'; ?>
