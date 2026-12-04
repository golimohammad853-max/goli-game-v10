
<?php

require_once __DIR__ . '/../config/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$productCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$activeProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();
$orderCount = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pendingReviews = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
$lowStock = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock <= 3")->fetchColumn();
$unpaidOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status IS NULL OR payment_status NOT IN ('paid','پرداخت شده','تأیید شده')")->fetchColumn();
$receiptPending = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status='pending_review'")->fetchColumn();
$paidRevenue = $pdo->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE payment_status='paid'")->fetchColumn();
$recentOrders = $pdo->query("SELECT id, order_number, customer_name, total_price, status, created_at FROM orders ORDER BY id DESC LIMIT 5")->fetchAll();

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>داشبورد مدیریت | GOLI GAME</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #101827;
            color: white;
            font-family: Tahoma, sans-serif;
        }

        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            width: 240px;
            height: 100vh;
            background: #172438;
            padding: 30px 18px;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            text-align: center;
            color: #4d91ff;
            margin-bottom: 45px;
        }

        .menu a {
            display: block;
            padding: 15px;
            margin-bottom: 10px;
            color: #c5d2e4;
            text-decoration: none;
            border-radius: 9px;
        }

        .menu a:hover,
        .menu a.active {
            background: #2878ff;
            color: white;
        }

        .main {
            margin-right: 240px;
            padding: 35px;
        }

        .welcome {
            color: #aab8cc;
            margin-bottom: 35px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
        }

        .card {
            background: #1c293b;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #293c55;
        }

        .card h3 {
            font-size: 15px;
            color: #aab8cc;
        }

        .number {
            font-size: 32px;
            font-weight: bold;
            color: #4d91ff;
        }

        .section {
            margin-top: 35px;
            padding: 25px;
            background: #1c293b;
            border-radius: 15px;
        }

        .section a {
            display: inline-block;
            margin-top: 10px;
            padding: 12px 18px;
            background: #2878ff;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .logout {
            position: absolute;
            bottom: 25px;
            right: 18px;
            left: 18px;
            text-align: center;
            background: #d94343;
            color: white;
            padding: 13px;
            border-radius: 8px;
            text-decoration: none;
        }

        @media (max-width: 750px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .logo {
                margin-bottom: 20px;
            }

            .logout {
                position: static;
                display: block;
                margin-top: 20px;
            }

            .main {
                margin-right: 0;
                padding: 20px;
            }
        }
    </style>
</head>

<body>

    <aside class="sidebar">

        <div class="logo">GOLI GAME</div>

        <nav class="menu">
            <a href="dashboard.php" class="active">داشبورد</a>
            <a href="products.php">مدیریت محصولات</a>
            <a href="orders.php">مدیریت سفارش‌ها</a>
            <a href="customers.php">مدیریت مشتری‌ها</a>
            <a href="reviews.php">مدیریت نظرات</a>
            <a href="settings.php">تنظیمات فروشگاه</a>
            <a href="change-password.php">تغییر رمز مدیریت</a>
            <a href="inventory.php">مدیریت موجودی</a>
            <a href="export-orders.php">خروجی سفارش‌ها (CSV)</a>
        </nav>

        <a class="logout" href="logout.php">خروج از حساب</a>

    </aside>

    <main class="main">

        <h1>داشبورد مدیریت</h1>

        <p class="welcome">
            خوش اومدی،
            <?= htmlspecialchars($_SESSION['admin_username'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <div class="cards">

            <div class="card">
                <h3>کل محصولات</h3>
                <div class="number"><?= $productCount ?></div>
            </div>

            <div class="card">
                <h3>محصولات فعال</h3>
                <div class="number"><?= $activeProducts ?></div>
            </div>

            <div class="card">
                <h3>کل سفارش‌ها</h3>
                <div class="number"><?= $orderCount ?></div>
            </div>

            <div class="card">
                <h3>مشتری‌ها</h3>
                <div class="number"><?= $userCount ?></div>
            </div>
            <div class="card"><h3>نظرات در انتظار بررسی</h3><div class="number"><?= (int)$pendingReviews ?></div></div>
            <div class="card"><h3>محصولات با موجودی کم (۳ یا کمتر)</h3><div class="number"><?= (int)$lowStock ?></div></div>
            <div class="card"><h3>سفارش‌های پرداخت‌نشده / بررسی‌نشده</h3><div class="number"><?= (int)$unpaidOrders ?></div></div>
            <div class="card"><h3>رسیدهای در انتظار بررسی</h3><div class="number"><?= (int)$receiptPending ?></div></div>
            <div class="card"><h3>فروش پرداخت‌شده</h3><div class="number"><?= number_format((float)$paidRevenue) ?> تومان</div></div>

        </div>

        <div class="section">
            <h2>آخرین سفارش‌ها</h2>
            <?php if ($recentOrders): ?>
            <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:520px"><thead><tr><th style="text-align:right;padding:10px;color:#7daeff">شماره</th><th style="text-align:right;padding:10px;color:#7daeff">مشتری</th><th style="text-align:right;padding:10px;color:#7daeff">مبلغ</th><th style="text-align:right;padding:10px;color:#7daeff">وضعیت</th><th style="text-align:right;padding:10px;color:#7daeff">تاریخ</th></tr></thead><tbody><?php foreach($recentOrders as $ro): ?><tr><td style="padding:10px;border-top:1px solid #35445a"><?= htmlspecialchars($ro['order_number'] ?? $ro['id'], ENT_QUOTES, 'UTF-8') ?></td><td style="padding:10px;border-top:1px solid #35445a"><?= htmlspecialchars($ro['customer_name'], ENT_QUOTES, 'UTF-8') ?></td><td style="padding:10px;border-top:1px solid #35445a"><?= number_format((float)$ro['total_price']) ?> تومان</td><td style="padding:10px;border-top:1px solid #35445a"><?= htmlspecialchars($ro['status'], ENT_QUOTES, 'UTF-8') ?></td><td style="padding:10px;border-top:1px solid #35445a"><?= htmlspecialchars($ro['created_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?></tbody></table></div>
            <?php else: ?><p>هنوز سفارشی ثبت نشده است.</p><?php endif; ?>
            <a href="orders.php">مشاهده همه سفارش‌ها</a>
        </div>

        <div class="section">

            <h2>مدیریت محصولات</h2>

            <p>از این قسمت می‌تونی محصولات فروشگاه رو مدیریت کنی.</p>

            <a href="products.php">ورود به مدیریت محصولات</a>

        </div>

    </main>

</body>
</html>
