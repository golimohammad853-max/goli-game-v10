<?php
// تنظیمات پیش‌فرض (XAMPP). روی هاست، به‌جای ویرایش این فایل،
// فایل config.local.php را بسازید (نمونه: config.local.sample.php).
$host = '127.0.0.1';
$dbname = 'goli-game';
$username = 'root';
$password = '';

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    require $local;
}

// روی هاست خطاها نباید به کاربر نشان داده شوند؛ فقط در لاگ ثبت می‌شوند.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('خطا در اتصال به پایگاه داده.');
}
