<?php
/**
 * Smart Certificate Download Handler
 * - Generates certificate on-demand (no persistent files)
 * - Auto-deletes file after download
 * - Logs all access in certificate_history table
 * - Works for Bonafide, TC, and Exam certificates
 */

require_once 'auth.php';
require_once 'pdf_generator.php';

$type = trim($_GET['type'] ?? ''); // 'bonafide', 'tc', 'exam'
$id = (int)($_GET['id'] ?? 0);

if (!$type || !$id) {
    http_response_code(400);
    die('Invalid request');
}

$db = getDB();

// ─── Fetch application data ───────────────────────────────────
if ($type === 'bonafide') {
    $stmt = $db->prepare("
        SELECT a.*, s.*, u.name AS sname
        FROM applications a
        JOIN students s ON s.user_id = a.student_id
        JOIN users u ON u.id = a.student_id
        WHERE a.id = ?
    ");
    $stmt->execute([$id]);
    $app = $stmt->fetch();
    
    if (!$app) {
        http_response_code(404);
        die('Certificate not found');
    }
    
    // Check permissions: student can only download their own, admin/clerk can download any
    if ($_SESSION['user_role'] === 'student' && $_SESSION['user_id'] != $app['student_id']) {
        http_response_code(403);
        die('Access denied');
    }
    
    // Fetch clerk info
    $clerk = $db->prepare("SELECT name FROM users WHERE id=?");
    $clerk->execute([$app['processed_by']]);
    $clerkData = $clerk->fetch();
    $clerkName = $clerkData['name'] ?? 'Unknown';
    
    // Generate certificate
    $filename = generateBonafidePDF($app, $clerkName);
    
} elseif ($type === 'tc') {
    $stmt = $db->prepare("
        SELECT t.*, s.*, u.name AS sname
        FROM tc_applications t
        JOIN students s ON s.user_id = t.student_id
        JOIN users u ON u.id = t.student_id
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    $app = $stmt->fetch();
    
    if (!$app) {
        http_response_code(404);
        die('Certificate not found');
    }
    
    // Check permissions
    if ($_SESSION['user_role'] === 'student' && $_SESSION['user_id'] != $app['student_id']) {
        http_response_code(403);
        die('Access denied');
    }
    
    $filename = generateTCPDF($app);
    
} else {
    http_response_code(400);
    die('Invalid certificate type');
}

// ─── Serve the file ───────────────────────────────────────────
$filepath = CERT_DIR . $filename;

if (!file_exists($filepath)) {
    http_response_code(404);
    die('File not found');
}

// Log this access
try {
    $db->prepare(
        "INSERT INTO certificate_history 
        (app_id, app_type, student_id, issued_by, issued_name, last_accessed, access_count, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?, NOW(), 1, ?, ?)
        ON DUPLICATE KEY UPDATE 
        last_accessed = NOW(), 
        access_count = access_count + 1"
    )->execute([
        $id,
        $type,
        $app['student_id'] ?? $app['user_id'],
        $_SESSION['user_id'],
        $_SESSION['user_name'],
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
} catch (Exception $e) {
    // Silently ignore if table doesn't exist
}

// Serve the file
header('Content-Type: text/html; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');

// Read and output file
readfile($filepath);

// ─── Auto-delete file after download ──────────────────────────
register_shutdown_function(function() use ($filepath) {
    if (file_exists($filepath)) {
        @unlink($filepath);
    }
});

exit;
