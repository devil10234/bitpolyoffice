<?php
// ─── Database ─────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_NAME',    'bitpolyoffice_db');
define('DB_CHARSET', 'utf8mb4');

// ─── App URL ──────────────────────────────────────────────
define('APP_URL',  'http://localhost/BitPolyOffice');
define('APP_NAME', 'BitPolyOffice');

// ─── Upload Directories ───────────────────────────────────
define('UPLOAD_DIR',    __DIR__ . '/../uploads/');
define('CERT_DIR',      __DIR__ . '/../certificates/');
define('CERT_URL',      APP_URL . '/certificates/');
define('UPLOAD_URL',    APP_URL . '/uploads/');

// ─── Email (Gmail SMTP) ───────────────────────────────────
define('SMTP_HOST',      'smtp.gmail.com');
define('SMTP_PORT',      587);
define('SMTP_USER',      'devendrathawari4444@gmail.com'); // Gmail address
define('SMTP_PASS',      'gdej bcwl tafc zqbn');   // App-specific password
define('SMTP_FROM',      'devendrathawari4444@gmail.com');  // Gmail address
define('SMTP_FROM_NAME', 'BitPolyOffice');
define('SMTP_ENABLED',   true); // Set to false to disable email

// ─── Session config for concurrent users ──────────────────
// Each user gets their own session — no conflict between users
ini_set('session.gc_maxlifetime', 86400);
ini_set('session.cookie_lifetime', 86400);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);

// ─── Database Connection ──────────────────────────────────
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ));
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:40px;background:#fee2e2;color:#991b1b;border-radius:8px;margin:40px auto;max-width:600px;">
                <h2>&#9888; Database Connection Failed</h2>
                <p>'.htmlspecialchars($e->getMessage()).'</p>
                <p>Check <code>includes/config.php</code> — verify DB_USER, DB_PASS, DB_NAME.</p>
            </div>');
        }
    }
    return $pdo;
}

// ─── Get Setting ──────────────────────────────────────────
function getSetting($key, $default = '') {
    static $cache = array();
    if (!isset($cache[$key])) {
        try {
            $db   = getDB();
            $stmt = $db->prepare("SELECT setting_val FROM settings WHERE setting_key=?");
            $stmt->execute(array($key));
            $row  = $stmt->fetch();
            $cache[$key] = $row ? $row['setting_val'] : $default;
        } catch (Exception $e) {
            return $default;
        }
    }
    return $cache[$key];
}
