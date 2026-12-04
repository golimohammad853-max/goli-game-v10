<?php
// شروع امن سشن + جلوگیری از ارسال فرم از دامنه‌ی دیگر (CSRF)
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
    if ($origin !== '') {
        $oh = parse_url($origin, PHP_URL_HOST);
        $me = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
        if ($oh && strcasecmp($oh, $me) !== 0) {
            http_response_code(403);
            exit('درخواست نامعتبر است.');
        }
    }
}

// مشخصات فنی: هر خط «عنوان: مقدار» ← JSON
function goli_specs_json($raw) {
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$raw) as $line) {
        $line = trim($line);
        if ($line === '') { continue; }
        $parts = preg_split('/\s*[:：]\s*/u', $line, 2);
        if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
            $out[] = [mb_substr($parts[0], 0, 60), mb_substr($parts[1], 0, 120)];
        }
        if (count($out) >= 24) { break; }
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE);
}
function goli_specs_lines($json) {
    $arr = json_decode((string)$json, true);
    if (!is_array($arr)) { return ''; }
    $lines = [];
    foreach ($arr as $k => $v) {
        if (is_array($v) && count($v) >= 2) { $lines[] = $v[0] . ': ' . $v[1]; }
        elseif (!is_array($v)) { $lines[] = $k . ': ' . $v; }
    }
    return implode("\n", $lines);
}

// گالری تصاویر: هر خط یک مسیر عکس (حداکثر ۸ تصویر)
function goli_ensure_gallery($pdo) {
    try {
        if (!$pdo->query("SHOW COLUMNS FROM products LIKE 'gallery'")->fetch()) {
            $pdo->exec("ALTER TABLE products ADD COLUMN gallery TEXT NULL");
        }
        return true;
    } catch (Throwable $e) {
        error_log('gallery column: ' . $e->getMessage());
        return false;
    }
}
function goli_gallery_json($raw) {
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$raw) as $line) {
        $line = trim($line);
        if ($line === '' || mb_strlen($line) > 200) { continue; }
        if (preg_match('/[\s<>"\'\\\\]/u', $line) || preg_match('/^(javascript|data|vbscript):/i', $line)) { continue; }
        $out[] = $line;
        if (count($out) >= 8) { break; }
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE);
}
function goli_gallery_lines($json) {
    $arr = json_decode((string)$json, true);
    return is_array($arr) ? implode("\n", array_filter($arr, 'is_string')) : '';
}
