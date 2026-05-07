<?php
require_once 'includes/config.php';
$db = getDB();
$users = array(
    array('admin',  'Admin@123'),
    array('clerk1', 'Clerk@123'),
    array('clerk2', 'Clerk@123'),
    array('ce001',  'Student@123'),
    array('ce002',  'Student@123'),
    array('me001',  'Student@123'),
    array('it001',  'Student@123'),
);
echo '<html><body style="font-family:monospace;padding:30px;background:#0f172a;color:#e2e8f0;">';
echo '<h2 style="color:#c9a84c;">&#128273; Password Fix — BitPolyOffice</h2><br>';
foreach ($users as $u) {
    $hash = password_hash($u[1], PASSWORD_BCRYPT, array('cost'=>12));
    $stmt = $db->prepare("UPDATE users SET password=? WHERE username=?");
    $stmt->execute(array($hash,$u[0]));
    echo '<div style="margin-bottom:8px;color:#4ade80;">&#10003; Updated: <strong>'.$u[0].'</strong> / '.$u[1].'</div>';
}
echo '<br><div style="color:#fbbf24;font-size:16px;font-weight:700;">&#10003; All passwords updated successfully!</div>';
echo '<br><a href="index.php" style="color:#60a5fa;">&#8594; Go to Login</a>';
echo '<br><br><div style="color:#ef4444;font-size:12px;">&#9888; DELETE this file after use for security!</div>';
echo '</body></html>';
