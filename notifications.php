<?php
require_once 'includes/auth.php';
requireLogin();
$db = getDB();
if (isset($_GET['mark_all'])) {
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute(array($_SESSION['user_id']));
}
if (isset($_GET['ajax'])) { http_response_code(200); exit; }
$back = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : APP_URL . '/index.php';
header('Location: ' . $back);
exit;
