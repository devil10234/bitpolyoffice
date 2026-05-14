<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/mailer.php';

// ═══════════════════════════════════════════════════════════════════
// MULTI-USER SAME-BROWSER SESSION SYSTEM
// ───────────────────────────────────────────────────────────────────
// Problem: Browsers share one cookie jar per domain.
//          Standard sessions use ONE cookie → only one login at a time.
//
// Solution: Use ONE shared PHP session (one cookie), but store EACH
//           user's data in a separate sub-key inside that session,
//           identified by a unique "slot ID" (sid) passed in the URL.
//
//   $_SESSION['slots']['abc123'] = [ user_id, role, name, ... ]  ← User A tab
//   $_SESSION['slots']['xyz789'] = [ user_id, role, name, ... ]  ← User B tab
//   $_SESSION['slots']['qwe456'] = [ user_id, role, name, ... ]  ← User C tab
//
// Each browser tab carries its own ?sid=xxx in the URL.
// Opening a new tab and logging in creates a new slot — never
// overwrites any existing slot.
// ═══════════════════════════════════════════════════════════════════

if (session_status() === PHP_SESSION_NONE) {
    session_name('BITPOLYOFFICE');
    session_set_cookie_params(array(
        'lifetime' => 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    session_start();
}

// Ensure the slots container exists
if (!isset($_SESSION['slots']) || !is_array($_SESSION['slots'])) {
    $_SESSION['slots'] = array();
}

// ─── Get the active slot ID for this request ──────────────────────
// Priority: POST > GET > none
function getActiveSid() {
    if (!empty($_POST['_sid'])) return preg_replace('/[^a-zA-Z0-9]/', '', $_POST['_sid']);
    if (!empty($_GET['sid']))   return preg_replace('/[^a-zA-Z0-9]/', '', $_GET['sid']);
    return null;
}

// ─── Get slot data for the current request ────────────────────────
function &getSlot() {
    $sid = getActiveSid();
    if ($sid && isset($_SESSION['slots'][$sid])) {
        return $_SESSION['slots'][$sid];
    }
    // Return a reference to a null placeholder (not logged in)
    $_SESSION['_null_slot'] = null;
    return $_SESSION['_null_slot'];
}

// ─── Create a new login slot and return its ID ────────────────────
function createSlot() {
    $sid = bin2hex(random_bytes(12)); // 24-char unique token
    $_SESSION['slots'][$sid] = array();
    return $sid;
}

// ─── Check if current slot is logged in ──────────────────────────
function isLoggedIn() {
    $slot = getSlot();
    return isset($slot['user_id']);
}

// ─── Build a URL with the current sid appended ───────────────────
function withSid($url, $sid = null) {
    if ($sid === null) $sid = getActiveSid();
    if (!$sid) return $url;
    $sep = strpos($url, '?') === false ? '?' : '&';
    return $url . $sep . 'sid=' . urlencode($sid);
}

// ─── Login ────────────────────────────────────────────────────────
function loginUser($username, $password) {
    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT u.*, s.roll_number, s.branch, s.year
         FROM users u
         LEFT JOIN students s ON s.user_id = u.id
         WHERE (u.username=? OR u.email=?) AND u.is_active=1"
    );
    $stmt->execute(array($username, $username));
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Create a brand-new slot for this login — never overwrites others
        $sid = createSlot();
        $_SESSION['slots'][$sid] = array(
            'user_id'    => $user['id'],
            'user_name'  => $user['name'],
            'user_role'  => $user['role'],
            'user_email' => $user['email'],
            'logged_at'  => time(),
        );
        if ($user['role'] === 'student') {
            $_SESSION['slots'][$sid]['roll_number'] = $user['roll_number'];
            $_SESSION['slots'][$sid]['branch']      = $user['branch'];
            $_SESSION['slots'][$sid]['year']        = (int)$user['year'];
        }
        return $sid; // Return the slot ID so index.php can embed it in redirect URL
    }
    return false;
}

// ─── Require Login (guards every page) ───────────────────────────
function requireLogin($role = null) {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php?error=' . urlencode('Please login first'));
        exit;
    }
    $slot = getSlot();
    if ($role && $slot['user_role'] !== $role) {
        $sid = getActiveSid();
        header('Location: ' . APP_URL . '/index.php?error=' . urlencode('Unauthorized access') . ($sid ? '&sid='.$sid : ''));
        exit;
    }
    // Populate $_SESSION superglobals for compatibility with rest of codebase
    $_SESSION['user_id']    = $slot['user_id'];
    $_SESSION['user_name']  = $slot['user_name'];
    $_SESSION['user_role']  = $slot['user_role'];
    $_SESSION['user_email'] = $slot['user_email'];
    if (isset($slot['roll_number'])) {
        $_SESSION['roll_number'] = $slot['roll_number'];
        $_SESSION['branch']      = $slot['branch'];
        $_SESSION['year']        = $slot['year'];
    }
}

// ─── Logout current slot only ────────────────────────────────────
function logout() {
    $sid = getActiveSid();
    if ($sid && isset($_SESSION['slots'][$sid])) {
        unset($_SESSION['slots'][$sid]);
    }
    // If no slots left, destroy the whole session
    if (empty($_SESSION['slots'])) {
        session_unset();
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
    }
    header('Location: ' . APP_URL . '/index.php?msg=' . urlencode('Logged out successfully'));
    exit;
}

// ─── Helpers ─────────────────────────────────────────────────────
function h($str) {
    return htmlspecialchars((string)($str !== null ? $str : ''), ENT_QUOTES, 'UTF-8');
}

function yearLabel($year) {
    $map = array(1=>'1st Year', 2=>'2nd Year', 3=>'3rd Year', 100=>'Passed Out');
    return isset($map[$year]) ? $map[$year] : "Year $year";
}

function addNotification($userId, $message, $type = 'info', $refId = null, $refType = null) {
    $db   = getDB();
    $stmt = $db->prepare(
        "INSERT INTO notifications (user_id,message,type,ref_id,ref_type) VALUES (?,?,?,?,?)"
    );
    $stmt->execute(array($userId, $message, $type, $refId, $refType));
}

function getUnreadCount($userId) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->execute(array($userId));
    return (int)$stmt->fetchColumn();
}

function generateSerial($prefix = 'BIT') {
    $db      = getDB();
    $year    = date('Y');
    $tblMap  = array('TC' => 'tc_applications', 'EXAM' => 'exam_applications');
    $tbl     = isset($tblMap[$prefix]) ? $tblMap[$prefix] : 'applications';
    $cnt     = $db->query("SELECT COUNT(*) FROM `$tbl` WHERE YEAR(created_at)=$year")->fetchColumn();
    return $prefix . '/' . $year . '/' . str_pad((int)$cnt + 1, 4, '0', STR_PAD_LEFT);
}

function redirect($url, $msg = '', $type = 'success') {
    // Always keep sid in redirects
    $url = withSid($url);
    if ($msg) {
        $sep  = strpos($url, '?') === false ? '?' : '&';
        $url .= $sep . ($type === 'error' ? 'error' : 'msg') . '=' . urlencode($msg);
    }
    header("Location: $url");
    exit;
}

function handleUpload($fileKey, $subDir, $allowedTypes = array()) {
    if (empty($_FILES[$fileKey]['name'])) return null;
    $file = $_FILES[$fileKey];
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = empty($allowedTypes) ? array('jpg','jpeg','png','pdf') : $allowedTypes;
    if (!in_array($ext, $allowed)) return false;
    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) return false;
    $dir = UPLOAD_DIR . $subDir . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $filename = uniqid('bpo_', true) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $dir . $filename)) return $filename;
    return false;
}
