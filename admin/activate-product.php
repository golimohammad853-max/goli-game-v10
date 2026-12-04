
<?php

require_once __DIR__ . '/../config/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['admin_csrf'])) { $_SESSION['admin_csrf'] = bin2hex(random_bytes(32)); }
$adminCsrf = $_SESSION['admin_csrf'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

if (!hash_equals($adminCsrf, $_POST['csrf'] ?? '')) { http_response_code(403); exit('درخواست نامعتبر است.'); }

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: products.php');
    exit;
}

$stmt = $pdo->prepare("
    UPDATE products
    SET is_active = 1
    WHERE id = ?
");

$stmt->execute([$id]);

header('Location: products.php?activated=1');
exit;
