<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

try {

    // دریافت نظرات تأییدشده برای نمایش عمومی
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        $stmt = $pdo->query("
            SELECT
                reviews.id,
                reviews.product_id,
                reviews.customer_name,
                reviews.rating,
                reviews.comment,
                reviews.created_at,
                products.name AS product_name
            FROM reviews
            INNER JOIN products ON products.id = reviews.product_id
            WHERE reviews.status = 'approved'
            ORDER BY reviews.id DESC
        ");

        echo json_encode([
            'success' => true,
            'reviews' => $stmt->fetchAll()
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // ثبت نظر جدید
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        require_once __DIR__ . '/../config/session.php';
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) { $data = []; }

        $productId = filter_var(
            $data['product_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $rating = filter_var(
            $data['rating'] ?? null,
            FILTER_VALIDATE_INT
        );

        $name = mb_substr(trim((string)($data['name'] ?? '')), 0, 30);
        $comment = trim((string)($data['comment'] ?? ''));

        if (
            !$productId ||
            !$rating ||
            $rating < 1 ||
            $rating > 5 ||
            mb_strlen($comment) < 3 ||
            mb_strlen($comment) > 400
        ) {
            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'اطلاعات واردشده معتبر نیست.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        if (time() - ($_SESSION['last_review'] ?? 0) < 30) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'لطفاً چند ثانیه بعد دوباره تلاش کن.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $check = $pdo->prepare("
            SELECT id FROM products
            WHERE id = ? AND is_active = 1
        ");

        $check->execute([$productId]);

        if (!$check->fetch()) {
            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'محصول موردنظر پیدا نشد.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO reviews (
                product_id,
                customer_name,
                rating,
                comment,
                status
            )
            VALUES (?, ?, ?, ?, 'pending')
        ");

        $stmt->execute([
            $productId,
            $name ?: 'گیمر',
            $rating,
            $comment
        ]);

        $_SESSION['last_review'] = time();
        echo json_encode([
            'success' => true,
            'message' => 'نظر شما ثبت شد و پس از تأیید نمایش داده می‌شود.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'درخواست نامعتبر است.'
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'خطا در ارتباط با پایگاه داده.'
    ], JSON_UNESCAPED_UNICODE);
}