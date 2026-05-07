<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// If already logged in via a valid sid, go straight to dashboard
if (isLoggedIn()) {
    $slot = getSlot();
    $sid  = getActiveSid();
    header('Location: ' . APP_URL . '/' . $slot['user_role'] . '/dashboard.php?sid=' . urlencode($sid));
    exit;
}

$error = '';
$sid   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$username || !$password) {
        $error = 'Please enter your username and password.';
    } else {
        $sid = loginUser($username, $password);
        if ($sid === false) {
            $error = 'Invalid credentials or account is inactive.';
            $sid   = null;
        } else {
            // Build redirect with sid embedded in URL
            $slot = $_SESSION['slots'][$sid];
            header('Location: ' . APP_URL . '/' . $slot['user_role'] . '/dashboard.php?sid=' . urlencode($sid));
            exit;
        }
    }
}

$appName      = getSetting('app_name', 'BitPolyOffice');
$collegeName  = getSetting('college_name', 'BIT College Polytechnic Institute');
$logoFile     = getSetting('college_logo', '');
$logoUrl      = $logoFile ? APP_URL . '/uploads/logos/' . $logoFile : '';
$supportEmail = getSetting('support_email', 'devendrathawari4444@gmail.com');
$footerText   = getSetting('footer_text', '&copy; Copyright Devendra Thawari');
$msg          = $_GET['msg']   ?? '';
$errG         = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Login — <?= h($appName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<style>
body {
  font-family:'Inter',sans-serif; min-height:100vh;
  background:linear-gradient(135deg,#0f2347 0%,#1a3a6b 50%,#2451a0 100%);
  display:flex; flex-direction:column; align-items:center; justify-content:center; padding:20px;
}
.login-card {
  background:#fff; border-radius:18px; padding:44px 40px;
  width:100%; max-width:420px; box-shadow:0 20px 60px rgba(0,0,0,.3);
}
.form-control { padding:11px 14px; border-color:#e2e8f0; border-radius:8px; font-size:14px; }
.form-control:focus { border-color:#1a3a6b; box-shadow:0 0 0 3px rgba(26,58,107,.1); }
.btn-login { background:#1a3a6b; color:#fff; padding:12px; border-radius:8px; font-weight:600; border:none; font-size:15px; }
.btn-login:hover { background:#2451a0; color:#fff; }
.eye-btn { cursor:pointer; position:absolute; right:12px; top:50%; transform:translateY(-50%); color:#94a3b8; border:none; background:none; }
.page-footer { color:rgba(255,255,255,.4); font-size:11px; margin-top:20px; text-align:center; }
.page-footer a { color:rgba(255,255,255,.6); }
.multi-note { background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.2); border-radius:10px; padding:10px 16px; color:rgba(255,255,255,.7); font-size:12px; text-align:center; margin-top:14px; }
</style>
</head>
<body>

<div class="login-card">
  <div class="text-center mb-4">
    <?php if ($logoUrl): ?>
    <img src="<?= h($logoUrl) ?>" style="height:60px;object-fit:contain;margin-bottom:10px;display:block;margin-left:auto;margin-right:auto;" alt="Logo">
    <?php else: ?>
    <div style="font-size:52px;margin-bottom:8px;">🎓</div>
    <?php endif; ?>
    <h4 style="font-family:'Playfair Display',serif;color:#1a3a6b;"><?= h($appName) ?></h4>
    <p style="color:#64748b;font-size:13px;"><?= h($collegeName) ?></p>
  </div>

  <?php if ($error || $errG): ?>
  <div class="alert alert-danger alert-dismissible fade show py-2 mb-3">
    <i class="bi bi-exclamation-circle me-2"></i><?= h($error ?: $errG) ?>
    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>
  <?php if ($msg): ?>
  <div class="alert alert-success alert-dismissible fade show py-2 mb-3">
    <i class="bi bi-check-circle me-2"></i><?= h($msg) ?>
    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <form method="POST" autocomplete="off">
    <div class="mb-3">
      <label class="form-label fw-500">Username / Email</label>
      <input type="text" name="username" class="form-control"
             placeholder="Enter your username or email"
             value="<?= h($_POST['username'] ?? '') ?>" required autofocus>
    </div>
    <div class="mb-4 position-relative">
      <label class="form-label fw-500">Password</label>
      <input type="password" name="password" id="pwdInput" class="form-control pe-5"
             placeholder="Enter your password" required>
      <button type="button" class="eye-btn" onclick="togglePwd()">
        <i class="bi bi-eye" id="eyeIcon"></i>
      </button>
    </div>
    <button type="submit" class="btn btn-login w-100">
      <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
    </button>
  </form>
</div>

<div class="multi-note">
  <i class="bi bi-layers me-1"></i>
  Multiple users can be logged in simultaneously — even in the same browser
</div>

<div class="page-footer mt-2">
  <?= $footerText ?> &nbsp;|&nbsp;
  Support: <a href="mailto:<?= h($supportEmail) ?>"><?= h($supportEmail) ?></a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
  var f = document.getElementById('pwdInput');
  var i = document.getElementById('eyeIcon');
  if (f.type === 'password') { f.type='text';     i.className='bi bi-eye-slash'; }
  else                       { f.type='password'; i.className='bi bi-eye'; }
}
</script>
</body>
</html>
