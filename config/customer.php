<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/database.php';

function goli_customer_id(): int { return (int)($_SESSION['customer_id'] ?? 0); }
function goli_customer_csrf(): string {
    if (empty($_SESSION['customer_csrf'])) $_SESSION['customer_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['customer_csrf'];
}
function goli_check_customer_csrf(): void {
    if (!hash_equals(goli_customer_csrf(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('درخواست نامعتبر است. صفحه را تازه‌سازی کنید.');
    }
}
function goli_digits(string $s): string {
    return strtr($s, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
}
function goli_phone(string $s): string { return preg_replace('/\s+/', '', goli_digits(trim($s))); }
function goli_answer(string $s): string {
    $s = trim(mb_strtolower($s, 'UTF-8'));
    return preg_replace('/\s+/u', ' ', $s);
}
function goli_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function goli_settings(PDO $pdo): array {
    $out=[]; foreach ($pdo->query('SELECT setting_key, setting_value FROM settings') as $r) $out[$r['setting_key']]=$r['setting_value'];
    return $out;
}
