<?php
// Requires: $pageTitle, $role
// Capture sid once for use throughout header
$_SID = getActiveSid();

$unread       = isLoggedIn() ? getUnreadCount($_SESSION['user_id']) : 0;
$appName      = getSetting('app_name', 'BitPolyOffice');
$logoFile     = getSetting('college_logo', '');
$logoUrl      = $logoFile ? UPLOAD_URL . 'logos/' . $logoFile : '';
$supportEmail = getSetting('support_email', 'devendrathawari4444@gmail.com');
$footerText   = getSetting('footer_text', '&copy; Copyright Devendra Thawari');

$roleColor = array('student'=>'#1a3a6b','clerk'=>'#065f46','admin'=>'#6b21a8');
$sideColor = isset($roleColor[$role]) ? $roleColor[$role] : '#1a3a6b';

// Helper: append sid to any internal URL
function s($url) {
    global $_SID;
    if (!$_SID) return $url;
    $sep = strpos($url, '?') === false ? '?' : '&';
    return $url . $sep . 'sid=' . urlencode($_SID);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle) ?> — <?= h($appName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<style>
:root { --sidebar: <?= $sideColor ?>; --accent: #c9a84c; --sw: 260px; }
*    { box-sizing:border-box; }
body { font-family:'Inter',sans-serif; background:#f4f6fb; margin:0; }
.sidebar { width:var(--sw); background:var(--sidebar); position:fixed; top:0; left:0; height:100vh; display:flex; flex-direction:column; z-index:1040; box-shadow:4px 0 20px rgba(0,0,0,0.15); transition:transform .3s; }
.sidebar-brand { padding:16px 20px; border-bottom:1px solid rgba(255,255,255,0.12); }
.sidebar-brand .brand-logo { width:40px; height:40px; object-fit:contain; border-radius:6px; margin-right:10px; }
.sidebar-brand h5 { font-family:'Playfair Display',serif; color:#fff; margin:0; font-size:17px; }
.sidebar-brand small { color:rgba(255,255,255,.6); font-size:11px; }
.sidebar-user { padding:12px 20px; border-bottom:1px solid rgba(255,255,255,.1); }
.s-avatar { width:36px; height:36px; border-radius:50%; background:rgba(255,255,255,.2); color:#fff; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:14px; flex-shrink:0; }
.s-name  { color:rgba(255,255,255,.9); font-size:13px; font-weight:500; }
.s-sub   { color:rgba(255,255,255,.5); font-size:11px; }
.sidebar-nav { flex:1; overflow-y:auto; padding:6px 0; }
.nav-item-link { display:flex; align-items:center; gap:10px; padding:11px 20px; color:rgba(255,255,255,.7); text-decoration:none; font-size:13.5px; font-weight:500; transition:all .2s; border-left:3px solid transparent; }
.nav-item-link:hover  { background:rgba(255,255,255,.1); color:#fff; }
.nav-item-link.active { background:rgba(255,255,255,.15); color:#fff; border-left-color:var(--accent); }
.nav-item-link i { font-size:16px; width:20px; text-align:center; flex-shrink:0; }
.nav-section-title { padding:10px 20px 4px; font-size:10px; text-transform:uppercase; letter-spacing:1px; color:rgba(255,255,255,.35); }
.sidebar-footer { padding:12px 20px; border-top:1px solid rgba(255,255,255,.1); }
.sidebar-footer-text { font-size:10px; color:rgba(255,255,255,.3); text-align:center; line-height:1.5; }
.main-wrap { margin-left:var(--sw); min-height:100vh; display:flex; flex-direction:column; }
.topbar { background:#fff; padding:11px 24px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e2e8f0; position:sticky; top:0; z-index:100; box-shadow:0 1px 4px rgba(0,0,0,.06); }
.topbar-title { font-size:16px; font-weight:600; color:#1e293b; }
.page-body { padding:22px 24px; flex:1; }
.card { border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,.06); }
.card-header { background:#fff; border-bottom:1px solid #e2e8f0; padding:14px 20px; border-radius:12px 12px 0 0; font-weight:600; font-size:14px; }
.stat-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:18px 20px; }
.stat-icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; }
.stat-value { font-size:26px; font-weight:700; color:#1e293b; line-height:1; }
.stat-label { font-size:12px; color:#64748b; font-weight:500; margin-top:3px; }
.table th { font-size:11.5px; text-transform:uppercase; letter-spacing:.4px; color:#64748b; background:#f8fafc; font-weight:600; border-bottom:2px solid #e2e8f0; }
.table td { font-size:13.5px; vertical-align:middle; }
.sbadge { padding:3px 11px; border-radius:999px; font-size:12px; font-weight:500; display:inline-block; }
.sb-pending  { background:#fef3c7; color:#92400e; }
.sb-approved { background:#d1fae5; color:#065f46; }
.sb-printed  { background:#dbeafe; color:#1e40af; }
.sb-rejected { background:#fee2e2; color:#991b1b; }
.sb-year1    { background:#e0e7ff; color:#3730a3; }
.sb-year2    { background:#dcfce7; color:#166534; }
.sb-year3    { background:#fdf4ff; color:#6b21a8; }
.sb-passout  { background:#fee2e2; color:#991b1b; }
.sb-active   { background:#dcfce7; color:#065f46; }
.sb-inactive { background:#fee2e2; color:#991b1b; }
.btn { border-radius:8px; font-size:13.5px; font-weight:500; }
.btn-app  { background:var(--sidebar); color:#fff; border:none; }
.btn-app:hover  { opacity:.9; color:#fff; }
.btn-gold { background:var(--accent); color:#1a3a6b; border:none; font-weight:600; }
.btn-gold:hover { background:#dbb85a; color:#1a3a6b; }
.form-control, .form-select { border-color:#e2e8f0; border-radius:8px; font-size:13.5px; }
.form-control:focus, .form-select:focus { border-color:var(--sidebar); box-shadow:0 0 0 3px rgba(26,58,107,.1); }
.form-label { font-size:13px; font-weight:500; color:#374151; margin-bottom:5px; }
.field-disabled { background:#f8fafc; color:#94a3b8; }
.notif-wrap { position:relative; }
.notif-badge { position:absolute; top:-4px; right:-4px; background:#dc2626; color:#fff; font-size:10px; font-weight:700; width:18px; height:18px; border-radius:50%; display:flex; align-items:center; justify-content:center; }
.notif-dropdown { width:340px; max-height:380px; overflow-y:auto; }
.notif-item { padding:10px 14px; border-bottom:1px solid #f1f5f9; }
.notif-item.unread { background:#f0f4ff; }
.notif-msg  { font-size:12.5px; color:#334155; }
.notif-time { font-size:11px; color:#94a3b8; margin-top:2px; }
.notice-card { border-left:4px solid var(--accent); background:#fffbeb; padding:12px 16px; border-radius:0 8px 8px 0; margin-bottom:10px; }
.notice-card h6 { font-size:13px; font-weight:600; margin-bottom:4px; color:#92400e; }
.notice-card p  { font-size:12px; color:#78350f; margin:0; }
.page-header h1 { font-size:22px; font-weight:700; color:#1e293b; }
.page-header p  { color:#64748b; font-size:13.5px; }
.site-footer { background:#fff; border-top:1px solid #e2e8f0; padding:12px 24px; text-align:center; font-size:12px; color:#94a3b8; }
.site-footer a { color:#1a3a6b; text-decoration:none; }
.alert { border-radius:10px; font-size:13.5px; }
@media(max-width:768px) {
  .sidebar { transform:translateX(-100%); }
  .sidebar.open { transform:translateX(0); }
  .main-wrap { margin-left:0; }
  .page-body { padding:14px; }
}
</style>
</head>
<body>

<div id="sideOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1039;" onclick="closeSidebar()"></div>

<div class="sidebar" id="sidebar">
  <div class="sidebar-brand d-flex align-items-center">
    <?php if ($logoUrl): ?>
    <img src="<?= h($logoUrl) ?>" class="brand-logo" alt="Logo">
    <?php else: ?>
    <span style="font-size:26px;margin-right:10px;">🎓</span>
    <?php endif; ?>
    <div>
      <h5><?= h($appName) ?></h5>
      <small>College Office System</small>
    </div>
  </div>

  <div class="sidebar-user d-flex align-items-center gap-2">
    <div class="s-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
    <div>
      <div class="s-name"><?= h($_SESSION['user_name']) ?></div>
      <div class="s-sub">
        <?php
          if ($role==='student') echo 'Student — '.h($_SESSION['roll_number']);
          elseif ($role==='clerk') echo 'Office Clerk';
          else echo 'Administrator';
        ?>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php
    $pg = basename($_SERVER['PHP_SELF']);
    if ($role === 'student'):
    ?>
      <span class="nav-section-title">Student Portal</span>
      <a class="nav-item-link <?= $pg==='dashboard.php'?'active':'' ?>" href="<?= s(APP_URL.'/student/dashboard.php') ?>"><i class="bi bi-house"></i> Dashboard</a>
      <a class="nav-item-link <?= $pg==='apply.php'?'active':'' ?>"     href="<?= s(APP_URL.'/student/apply.php') ?>"><i class="bi bi-file-earmark-plus"></i> Apply — Bonafide</a>
      <a class="nav-item-link <?= $pg==='applications.php'?'active':'' ?>" href="<?= s(APP_URL.'/student/applications.php') ?>"><i class="bi bi-list-ul"></i> My Bonafide</a>
      <?php if (isset($_SESSION['year']) && $_SESSION['year'] == 100): ?>
      <a class="nav-item-link <?= $pg==='tc_apply.php'?'active':'' ?>"  href="<?= s(APP_URL.'/student/tc_apply.php') ?>"><i class="bi bi-file-earmark-arrow-up"></i> Apply — TC</a>
      <a class="nav-item-link <?= $pg==='tc_status.php'?'active':'' ?>" href="<?= s(APP_URL.'/student/tc_status.php') ?>"><i class="bi bi-card-checklist"></i> My TC Status</a>
      <?php endif; ?>
      <a class="nav-item-link <?= $pg==='exam_apply.php'?'active':'' ?>"  href="<?= s(APP_URL.'/student/exam_apply.php') ?>"><i class="bi bi-journal-text"></i> Apply — Exam Form</a>
      <a class="nav-item-link <?= $pg==='exam_status.php'?'active':'' ?>" href="<?= s(APP_URL.'/student/exam_status.php') ?>"><i class="bi bi-patch-check"></i> My Exam Status</a>
      <a class="nav-item-link <?= $pg==='documents.php'?'active':'' ?>"   href="<?= s(APP_URL.'/student/documents.php') ?>"><i class="bi bi-folder2-open"></i> Documents</a>
      <a class="nav-item-link <?= $pg==='profile.php'?'active':'' ?>"     href="<?= s(APP_URL.'/student/profile.php') ?>"><i class="bi bi-person-circle"></i> My Profile</a>

    <?php elseif ($role === 'clerk'): ?>
      <span class="nav-section-title">Clerk Panel</span>
      <a class="nav-item-link <?= $pg==='dashboard.php'?'active':'' ?>"    href="<?= s(APP_URL.'/clerk/dashboard.php') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <a class="nav-item-link <?= $pg==='add_student.php'?'active':'' ?>"  href="<?= s(APP_URL.'/clerk/add_student.php') ?>"><i class="bi bi-person-plus"></i> Add Student</a>
      <a class="nav-item-link <?= $pg==='applications.php'?'active':'' ?>" href="<?= s(APP_URL.'/clerk/applications.php') ?>"><i class="bi bi-clipboard-check"></i> Bonafide Requests</a>
      <a class="nav-item-link <?= $pg==='tc_requests.php'?'active':'' ?>"  href="<?= s(APP_URL.'/clerk/tc_requests.php') ?>"><i class="bi bi-file-earmark-text"></i> TC Requests</a>
      <a class="nav-item-link <?= $pg==='exam_requests.php'?'active':'' ?>" href="<?= s(APP_URL.'/clerk/exam_requests.php') ?>"><i class="bi bi-journal-check"></i> Exam Form Requests</a>
      <a class="nav-item-link <?= $pg==='notices.php'?'active':'' ?>"      href="<?= s(APP_URL.'/clerk/notices.php') ?>"><i class="bi bi-megaphone"></i> Notice Board</a>
      <a class="nav-item-link <?= $pg==='documents.php'?'active':'' ?>"    href="<?= s(APP_URL.'/clerk/documents.php') ?>"><i class="bi bi-folder2-open"></i> Documents</a>

    <?php elseif ($role === 'admin'): ?>
      <span class="nav-section-title">Admin Panel</span>
      <a class="nav-item-link <?= $pg==='dashboard.php'?'active':'' ?>"   href="<?= s(APP_URL.'/admin/dashboard.php') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <span class="nav-section-title">Users</span>
      <a class="nav-item-link <?= $pg==='students.php'?'active':'' ?>"    href="<?= s(APP_URL.'/admin/students.php') ?>"><i class="bi bi-people"></i> Manage Students</a>
      <a class="nav-item-link <?= $pg==='clerks.php'?'active':'' ?>"      href="<?= s(APP_URL.'/admin/clerks.php') ?>"><i class="bi bi-person-badge"></i> Manage Clerks</a>
      <a class="nav-item-link <?= $pg==='passwords.php'?'active':'' ?>"   href="<?= s(APP_URL.'/admin/passwords.php') ?>"><i class="bi bi-key"></i> User Passwords</a>
      <span class="nav-section-title">Applications</span>
      <a class="nav-item-link <?= $pg==='applications.php'?'active':'' ?>" href="<?= s(APP_URL.'/admin/applications.php') ?>"><i class="bi bi-file-earmark"></i> All Bonafide</a>
      <a class="nav-item-link <?= $pg==='tc_list.php'?'active':'' ?>"     href="<?= s(APP_URL.'/admin/tc_list.php') ?>"><i class="bi bi-file-earmark-text"></i> All TC</a>
      <span class="nav-section-title">Settings</span>
      <a class="nav-item-link <?= $pg==='settings.php'?'active':'' ?>"    href="<?= s(APP_URL.'/admin/settings.php') ?>"><i class="bi bi-gear"></i> College Settings</a>
      <a class="nav-item-link <?= $pg==='documents.php'?'active':'' ?>"   href="<?= s(APP_URL.'/admin/documents.php') ?>"><i class="bi bi-folder2-open"></i> Documents</a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= s(APP_URL.'/logout.php') ?>" class="nav-item-link" style="color:#fca5a5;padding:8px 0;">
      <i class="bi bi-box-arrow-left"></i> Logout
    </a>
    <div class="sidebar-footer-text mt-1"><?= $footerText ?></div>
  </div>
</div>

<div class="main-wrap">
  <div class="topbar">
    <div class="d-flex align-items-center gap-2">
      <button class="btn btn-sm btn-light d-md-none" onclick="openSidebar()">
        <i class="bi bi-list fs-5"></i>
      </button>
      <span class="topbar-title"><?= h($pageTitle) ?></span>
    </div>
    <div class="d-flex align-items-center gap-2">
      <div class="dropdown notif-wrap">
        <button class="btn btn-sm btn-light position-relative" data-bs-toggle="dropdown">
          <i class="bi bi-bell fs-5"></i>
          <?php if ($unread > 0): ?>
          <span class="notif-badge"><?= min($unread,9) ?><?= $unread>9?'+':'' ?></span>
          <?php endif; ?>
        </button>
        <div class="dropdown-menu dropdown-menu-end notif-dropdown p-0 shadow border-0">
          <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
            <strong style="font-size:13px;">Notifications<?= $unread>0?" ($unread)":'' ?></strong>
            <?php if ($unread > 0): ?>
            <a href="<?= s(APP_URL.'/notifications.php?mark_all=1') ?>" style="font-size:11px;color:var(--sidebar);">Mark all read</a>
            <?php endif; ?>
          </div>
          <?php
            $dbN = getDB();
            $nn  = $dbN->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 15");
            $nn->execute(array($_SESSION['user_id']));
            $allN = $nn->fetchAll();
            if (empty($allN)):
          ?>
          <div class="text-center text-muted p-4" style="font-size:12px;">No notifications</div>
          <?php else: foreach ($allN as $n): ?>
          <div class="notif-item <?= $n['is_read']?'':'unread' ?>">
            <div class="notif-msg">
              <?= $n['type']==='success'?'✅':($n['type']==='warning'?'⚠️':($n['type']==='error'?'❌':'ℹ️')) ?>
              <?= h($n['message']) ?>
            </div>
            <div class="notif-time"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
      <div class="s-avatar" style="background:var(--sidebar);">
        <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
      </div>
    </div>
  </div>

  <div class="page-body">

<?php
// ── Auto-inject sid into all forms on this page via JS ──────────────
// This handles every <form> in every page file automatically —
// no need to manually add hidden fields to 31 PHP files.
if ($_SID):
?>
<script>
(function(){
  var SID = <?= json_encode($_SID) ?>;
  // Inject sid into all internal links that don't already have it
  document.addEventListener('DOMContentLoaded', function() {
    // 1) All <a href> links pointing to our app
    document.querySelectorAll('a[href]').forEach(function(a) {
      var href = a.getAttribute('href');
      if (href && href.indexOf('javascript') === -1 && href.indexOf('mailto') === -1
          && href.indexOf('#') !== 0 && href.indexOf('sid=') === -1) {
        a.href = href + (href.indexOf('?') === -1 ? '?' : '&') + 'sid=' + encodeURIComponent(SID);
      }
    });
    // 2) All <form> elements — add hidden _sid input
    document.querySelectorAll('form').forEach(function(f) {
      if (!f.querySelector('input[name="_sid"]')) {
        var inp = document.createElement('input');
        inp.type  = 'hidden';
        inp.name  = '_sid';
        inp.value = SID;
        f.appendChild(inp);
      }
    });
  });
})();
</script>
<?php endif; ?>
