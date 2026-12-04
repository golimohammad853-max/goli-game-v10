
<?php

require_once __DIR__ . '/../config/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['admin_csrf'])) { $_SESSION['admin_csrf'] = bin2hex(random_bytes(32)); }

$stmt = $pdo->query("
   SELECT id, name, price, stock, is_active
FROM products
ORDER BY is_active DESC, id ASC
");

$products = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>مدیریت محصولات | GOLI GAME</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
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
            border-radius: 14px;
            padding: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th, td {
            padding: 15px;
            text-align: right;
            border-bottom: 1px solid #35445a;
        }

        th {
            color: #70a9ff;
        }

        .back {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 20px;
            background: #2878ff;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
        .add-button {
    display: inline-block;
    margin-bottom: 20px;
    padding: 12px 20px;
    background: #2878ff;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}
    </style>
</head>

<body>

    <h1>مدیریت محصولات</h1>
<a href="add-product.php" class="add-button">
    + افزودن محصول جدید
</a>
    
<div class="table-box">

    <table>
        <thead>
            <tr>
                <th>شناسه</th>
                <th>نام محصول</th>
                <th>قیمت</th>
                <th>موجودی</th>
                <th>وضعیت</th>
                <th>عملیات</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($products as $product): ?>

                <tr>
                    <td><?= (int) $product['id'] ?></td>

                    <td>
                        <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= number_format((float) $product['price']) ?> تومان
                    </td>

                    <td><?= (int) $product['stock'] ?></td>

                    <td>
                        <?= $product['is_active'] ? 'فعال' : 'غیرفعال' ?>
                    </td>

                    <td>

                        <?php if ($product['is_active']): ?>

                            <a href="edit-product.php?id=<?= (int) $product['id'] ?>"
                               style="color:#70a9ff; text-decoration:none;">
                                ویرایش
                            </a>

                            <form method="POST" action="delete-product.php"
                                  onsubmit="return confirm('از غیرفعال کردن این محصول مطمئنی؟');"
                                  style="display:inline-block; margin-right:10px;">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                <input type="hidden" name="id"
                                       value="<?= (int) $product['id'] ?>">

                                <button type="submit"
                                        style="background:#d94343; color:white; border:0; padding:8px 12px; border-radius:6px; cursor:pointer;">
                                    حذف
                                </button>

                            </form>

                        <?php else: ?>

                            <form method="POST" action="activate-product.php">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                <input type="hidden" name="id"
                                       value="<?= (int) $product['id'] ?>">

                                <button type="submit"
                                        style="background:#168653; color:white; border:0; padding:8px 12px; border-radius:6px; cursor:pointer;">
                                    فعال‌سازی مجدد
                                </button>

                            </form>

                        <?php endif; ?>

                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>
    </table>

</div>


    <a class="back" href="dashboard.php">بازگشت به داشبورد</a>

</body>
</html>
