
<?php

require_once __DIR__ . '/../config/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['admin_csrf'])) { $_SESSION['admin_csrf'] = bin2hex(random_bytes(32)); }
$adminCsrf = $_SESSION['admin_csrf'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('شناسه محصول معتبر نیست.');
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    exit('محصول موردنظر پیدا نشد.');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($adminCsrf, $_POST['csrf'] ?? '')) { http_response_code(403); exit('درخواست نامعتبر است.'); }

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_INT);
    $oldPrice = filter_var($_POST['old_price'] ?? '0', FILTER_VALIDATE_INT);
    $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
    $image = trim($_POST['image'] ?? '');
    $specs = goli_specs_json($_POST['specs'] ?? '');
    $gallery = goli_gallery_json($_POST['gallery'] ?? '');
    $galleryOk = goli_ensure_gallery($pdo);
    $categoryId = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);

    if (
        $name === '' ||
        $price === false || $price < 0 ||
        $oldPrice === false || $oldPrice < 0 ||
        $stock === false || $stock < 0 ||
        $categoryId === false || $categoryId < 1
    ) {
        $message = 'لطفاً اطلاعات معتبر وارد کن.';
    } else {

        $check = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
        $check->execute([$categoryId]);

        if (!$check->fetch()) {
            $message = 'دسته‌بندی انتخاب‌شده معتبر نیست.';
        } else {

            $update = $pdo->prepare("
                UPDATE products
                SET name = ?,
                    description = ?,
                    price = ?,
                    old_price = ?,
                    image = ?,
                    stock = ?,
                    category_id = ?,
                    specs = ?
                WHERE id = ?
            ");

            $update->execute([
                $name,
                $description,
                $price,
                $oldPrice,
                $image,
                $stock,
                $categoryId,
                $specs,
                $id
            ]);
            if ($galleryOk) {
                try {
                    $pdo->prepare('UPDATE products SET gallery = ? WHERE id = ?')->execute([$gallery, $id]);
                } catch (Throwable $e) { error_log($e->getMessage()); }
            }

            header("Location: edit-product.php?id=$id&saved=1");
            exit;
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

$categories = $pdo->query("
    SELECT id, name FROM categories ORDER BY id ASC
")->fetchAll();

if (isset($_GET['saved'])) {
    $message = 'تغییرات با موفقیت ذخیره شد!';
}

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ویرایش محصول | GOLI GAME</title>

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

        .form-box {
            max-width: 600px;
            margin: 30px auto;
            padding: 25px;
            background: #1c293b;
            border-radius: 15px;
        }

        h2 {
            text-align: center;
        }

        label {
            display: block;
            margin-top: 18px;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #40516b;
            border-radius: 8px;
            background: #101827;
            color: white;
        }

        button, .back {
            display: inline-block;
            width: 100%;
            margin-top: 22px;
            padding: 13px;
            border: none;
            border-radius: 8px;
            background: #2878ff;
            color: white;
            text-align: center;
            text-decoration: none;
            font-size: 16px;
            cursor: pointer;
        }

        .message {
            text-align: center;
            color: #75e6a1;
        }
    </style>
</head>

<body>

<div class="form-box">

    <h2>ویرایش محصول</h2>

    <form method="POST">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label>نام محصول</label>
        <input type="text" name="name"
               value="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
               required>

        <label>توضیحات</label>
        <textarea name="description" rows="4"><?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

        <label>تصاویر گالری (هر خط یک مسیر، حداکثر ۸ تا)</label>
        <textarea name="gallery" rows="4" placeholder="ps5-2.png&#10;ps5-3.png"><?= htmlspecialchars(goli_gallery_lines($product['gallery'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>

        <label>مشخصات فنی (هر خط: عنوان: مقدار)</label>
        <textarea name="specs" rows="5" placeholder="حافظه: ۱ ترابایت&#10;رزولوشن: 4K"><?= htmlspecialchars(goli_specs_lines($product['specs'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>

        <label>قیمت (تومان)</label>
        <input type="number" name="price" min="0"
               value="<?= (int) $product['price'] ?>" required>

        <label>قیمت قبلی (تومان)</label>
        <input type="number" name="old_price" min="0"
               value="<?= (int) $product['old_price'] ?>">

        <label>موجودی</label>
        <input type="number" name="stock" min="0"
               value="<?= (int) $product['stock'] ?>" required>

        <label>آدرس تصویر</label>
        <input type="text" name="image"
               value="<?= htmlspecialchars($product['image'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label>دسته‌بندی</label>
        <select name="category_id" required>

            <?php foreach ($categories as $category): ?>

                <option value="<?= (int) $category['id'] ?>"
                    <?= $product['category_id'] == $category['id'] ? 'selected' : '' ?>>

                    <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">ذخیره تغییرات</button>

    </form>

    <?php if ($message): ?>
        <p class="message">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <a class="back" href="products.php">بازگشت به محصولات</a>

</div>

</body>
</html>
