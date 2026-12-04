
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

try {
    $hasGallery = (bool) $pdo->query("SHOW COLUMNS FROM products LIKE 'gallery'")->fetch();
    $galleryCol = $hasGallery ? 'p.gallery' : 'NULL AS gallery';
    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.name,
            p.description,
            p.price,
            p.old_price,
            p.image,
            p.specs,
            {$galleryCol},
            p.stock,
            c.name AS cat
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1
        ORDER BY p.id ASC
    ");

    $stmt->execute();

    $products = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'products' => $products
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'خطا در دریافت محصولات'
    ], JSON_UNESCAPED_UNICODE);
}
