
<?php

require_once __DIR__ . '/../config/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['admin_csrf'])) { $_SESSION['admin_csrf'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['admin_csrf'];

$allowedStatuses = [
    'در انتظار بررسی',
    'تأیید شده',
    'در حال آماده‌سازی',
    'ارسال شده',
    'لغو شده'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) { http_response_code(403); exit('درخواست نامعتبر است.'); }
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['status'] ?? '';
    $paymentAction = $_POST['payment_action'] ?? '';

    if ($orderId && in_array($newStatus, $allowedStatuses, true)) {
        if ($newStatus === 'لغو شده') {
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare('SELECT stock_reserved, stock_released, payment_status FROM orders WHERE id = ? FOR UPDATE');
                $lock->execute([$orderId]); $orderLock = $lock->fetch();
                if ($orderLock && (int)$orderLock['stock_reserved'] === 1 && (int)$orderLock['stock_released'] === 0 && $orderLock['payment_status'] !== 'paid') {
                    $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
                    $items->execute([$orderId]);
                    $restore = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                    foreach ($items->fetchAll() as $item) $restore->execute([(int)$item['quantity'], (int)$item['product_id']]);
                    $pdo->prepare('UPDATE orders SET stock_released = 1 WHERE id = ?')->execute([$orderId]);
                }
                $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$newStatus, $orderId]);
                $pdo->commit();
            } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
        } else {
            $update = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $update->execute([$newStatus, $orderId]);
        }
    }
    if ($orderId && in_array($paymentAction, ['paid','unpaid','rejected'], true)) {
        $paymentValue = $paymentAction === 'paid' ? 'paid' : ($paymentAction === 'rejected' ? 'rejected' : 'unpaid');
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT stock_reserved, stock_released, payment_status FROM orders WHERE id = ? FOR UPDATE');
            $lock->execute([$orderId]); $orderLock = $lock->fetch();
            $update = $pdo->prepare('UPDATE orders SET payment_status = ?, payment_reviewed_at = NOW(), payment_reviewed_by = ? WHERE id = ?');
            $update->execute([$paymentValue, $_SESSION['admin_id'], $orderId]);
            $pdo->commit();
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    }

    header('Location: orders.php');
    exit;
}

$stmt = $pdo->query("
    SELECT
        id,
        order_number,
        customer_name,
        phone,
        total_price,
        status,
        payment_status,
        receipt_path,
        payment_submitted_at,
        created_at
    FROM orders
    ORDER BY id DESC
");

$orders = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>مدیریت سفارش‌ها | GOLI GAME</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #101827;
            color: white;
            font-family: Tahoma, sans-serif;
        }

        h1 {
            margin-bottom: 25px;
        }

        .table-box {
            overflow-x: auto;
            background: #1c293b;
            padding: 20px;
            border-radius: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th, td {
            padding: 15px;
            text-align: right;
            border-bottom: 1px solid #40516b;
        }

        th {
            color: #7daeff;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #b8c5d8;
        }

        a {
            color: #7daeff;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <h1>مدیریت سفارش‌ها</h1>

    <p><a href="dashboard.php">بازگشت به داشبورد</a></p>

    <div class="table-box">

        <table>
           
<thead>
    <tr>
        <th>شماره سفارش</th>
        <th>نام مشتری</th>
        <th>شماره تماس</th>
        <th>مبلغ کل</th>
        <th>رسید پرداخت</th>
        <th>وضعیت پرداخت</th>
        <th>وضعیت سفارش</th>
        <th>تاریخ ثبت</th>
    </tr>
</thead>

           
<tbody>

    <?php if (count($orders) > 0): ?>

        <?php foreach ($orders as $order): ?>

            <tr>
                <td>
                    <?= htmlspecialchars($order['order_number'] ?? $order['id'], ENT_QUOTES, 'UTF-8') ?>
                </td>

                <td>
                    <?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?>
                </td>

                <td>
                    <?= htmlspecialchars($order['phone'], ENT_QUOTES, 'UTF-8') ?>
                </td>

                <td>
                    <?= number_format((float) $order['total_price']) ?>
                    تومان
                </td>

                <td>
                    <?php if (!empty($order['receipt_path']) && str_starts_with($order['receipt_path'], 'private_uploads/receipts/')): ?>
                        <a target="_blank" rel="noopener" href="receipt.php?id=<?= (int)$order['id'] ?>">مشاهده رسید</a>
                    <?php else: ?>بدون رسید<?php endif; ?>
                </td>
                <td>
                    <?= htmlspecialchars($order['payment_status'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                    <form method="POST" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <button name="payment_action" value="paid" type="submit">تأیید پرداخت</button>
                        <button name="payment_action" value="rejected" type="submit">رد رسید</button>
                    </form>
                </td>

                <td>
                    <form method="POST" style="display:flex; gap:8px; align-items:center;">

                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input
                            type="hidden"
                            name="order_id"
                            value="<?= (int) $order['id'] ?>"
                        >

                        <select name="status">
                            <?php if (!in_array($order['status'], $allowedStatuses, true)): ?>
                                <option value="<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>" selected>
                                    <?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endif; ?>

                            <?php foreach ($allowedStatuses as $status): ?>
                                <option
                                    value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $order['status'] === $status ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit">ذخیره</button>

                    </form>
                </td>

                <td>
                    <?= htmlspecialchars($order['created_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                </td>
            </tr>

        <?php endforeach; ?>

    <?php else: ?>

        <tr>
            <td colspan="8" class="empty">
                هنوز سفارشی ثبت نشده است.
            </td>
        </tr>

    <?php endif; ?>

</tbody>

        </table>

    </div>

</body>
</html>
