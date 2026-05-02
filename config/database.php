<?php
/**
 * إعدادات الاتصال بقاعدة البيانات
 * Database Connection Configuration
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'attendance_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// مسارات الرفع
define('UPLOAD_LOGOS', __DIR__ . '/../uploads/logos/');
define('UPLOAD_EMPLOYEES', __DIR__ . '/../uploads/employees/');
define('UPLOAD_QRCODES', __DIR__ . '/../uploads/qrcodes/');

// الاتصال بقاعدة البيانات باستخدام PDO
function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
        }
    }
    return $pdo;
}

// بدء الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// الحصول على بيانات المؤسسة الحالية
function getCurrentInstitution() {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT * FROM institution ORDER BY id DESC LIMIT 1");
    return $stmt->fetch();
}
