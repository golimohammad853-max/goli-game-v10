
<?php

require_once __DIR__ . '/../config/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['admin_csrf'])) { $_SESSION['admin_csrf'] = bin2hex(random_bytes(32)); }
$adminCsrf = $_SESSION['admin_csrf'];

// تأیید یا رد نظر
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($adminCsrf, $_POST['csrf'] ?? '')) { http_response_code(403); exit('درخواست نامعتبر است.'); }

    $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';

    if ($reviewId && in_array($action, ['approve', 'reject'], true)) {

        $newStatus = $action === 'approve' ? 'approved' : 'rejected';

        $update = $pdo->prepare("
            UPDATE reviews
            SET status = ?
            WHERE id = ?
        ");

        $update->execute([$newStatus, $reviewId]);
    }

    header('Location: reviews.php');
    exit;
}

// دریافت نظرات
$stmt = $pdo->query("
    SELECT
        reviews.id,
        reviews.product_id,
        reviews.customer_name,
        reviews.rating,
        reviews.comment,
        reviews.status,
        reviews.created_at,
        products.name AS product_name
    FROM reviews
    LEFT JOIN products ON products.id = reviews.product_id
    ORDER BY reviews.id DESC
");

$reviews = $stmt->fetchAll();

// تبدیل وضعیت انگلیسی به فارسی
$statusLabels = [
    'pending' => 'در انتظار بررسی',
    'approved' => 'تأیید شده',
    'rejected' => 'رد شده'
];

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>مدیریت نظرات | GOLI GAME</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Tahoma, sans-serif;
            background: #080d1b;
            color: #fff;
            padding: 30px;
        }

        .container {
            max-width: 1400px;
            margin: auto;
        }

        h1 {
            margin-bottom: 10px;
            color: #60a5fa;
        }

        .subtitle {
            color: #94a3b8;
            margin-bottom: 30px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #60a5fa;
            text-decoration: none;
        }

        .table-box {
            background: #111827;
            border: 1px solid #263449;
            border-radius: 14px;
            padding: 20px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th {
            background: #1e293b;
            color: #93c5fd;
            padding: 15px;
            text-align: right;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #263449;
            color: #dbeafe;
            vertical-align: middle;
        }

        tr:hover {
            background: #172033;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 7px;
            font-size: 12px;
        }

        .pending {
            background: #78350f;
            color: #fde68a;
        }

        .approved {
            background: #14532d;
            color: #bbf7d0;
        }

        .rejected {
            background: #7f1d1d;
            color: #fecaca;
        }

        .actions {
            display: flex;
            gap: 8px;
        }

        button {
            border: none;
            padding: 9px 13px;
            border-radius: 7px;
            cursor: pointer;
            font-family: Tahoma;
            font-size: 12px;
        }

        .approve {
            background: #16a34a;
            color: white;
        }

        .reject {
            background: #dc2626;
            color: white;
        }

        button:hover {
            opacity: 0.8;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #94a3b8;
        }

        .comment {
            max-width: 250px;
            line-height: 1.8;
        }

    </style>

</head>

<body>

<div class="container">

    <a class="back-link" href="dashboard.php">
        ← بازگشت به داشبورد
    </a>

    <h1>مدیریت نظرات کاربران</h1>

    <p class="subtitle">
        مشاهده، تأیید و رد نظرات ثبت‌شده در فروشگاه
    </p>

    <div class="table-box">

        <table>

            <thead>
                <tr>
                    <th>شناسه</th>
                    <th>محصول</th>
                    <th>نام مشتری</th>
                    <th>امتیاز</th>
                    <th>متن نظر</th>
                    <th>وضعیت</th>
                    <th>تاریخ ثبت</th>
                    <th>عملیات</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($reviews) > 0): ?>

                    <?php foreach ($reviews as $review): ?>

                        <tr>

                            <td>
                                <?= (int) $review['id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($review['product_name'] ?? 'محصول حذف شده') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($review['customer_name']) ?>
                            </td>

                            <td>
                                <?= (int) $review['rating'] ?> از ۵
                            </td>

                            <td class="comment">
                                <?= nl2br(htmlspecialchars($review['comment'])) ?>
                            </td>

                            <td>

                                <?php
                                $status = $review['status'];
                                $statusClass = in_array($status, ['pending', 'approved', 'rejected'], true)
                                    ? $status
                                    : 'pending';
                                ?>

                                <span class="status <?= $statusClass ?>">
                                    <?= htmlspecialchars($statusLabels[$status] ?? 'نامشخص') ?>
                                </span>

                            </td>

                            <td>
                                <?= htmlspecialchars($review['created_at']) ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <form method="POST">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                        <input
                                            type="hidden"
                                            name="review_id"
                                            value="<?= (int) $review['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="approve"
                                        >

                                        <button class="approve" type="submit">
                                            تأیید
                                        </button>

                                    </form>

                                    <form method="POST">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                        <input
                                            type="hidden"
                                            name="review_id"
                                            value="<?= (int) $review['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="reject"
                                        >

                                        <button class="reject" type="submit">
                                            رد
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            هنوز هیچ نظری ثبت نشده است.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
