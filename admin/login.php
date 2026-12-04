
<?php

require_once __DIR__ . '/../config/session.php';

require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT id, username, password_hash
         FROM admins
         WHERE username = ?
         LIMIT 1"
    );

    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if (($_SESSION['login_lock'] ?? 0) > time()) {
        $error = 'تلاش‌های ناموفق زیاد بود؛ چند دقیقه بعد دوباره امتحان کن.';
    } elseif ($admin && password_verify($password, $admin['password_hash'])) {
        unset($_SESSION['login_fails'], $_SESSION['login_lock']);

        session_regenerate_id(true);

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        header('Location: dashboard.php');
        exit;

    } else {
        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= 5) { $_SESSION['login_lock'] = time() + 300; $_SESSION['login_fails'] = 0; }
        $error = 'نام کاربری یا رمز عبور اشتباه است.';
    }
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ورود مدیریت | GOLI GAME</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #101827;
            color: white;
            font-family: Tahoma, sans-serif;
        }

        .login-box {
            width: 90%;
            max-width: 400px;
            padding: 35px;
            background: #1c293b;
            border-radius: 18px;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        input {
            width: 100%;
            padding: 13px;
            margin: 10px 0 20px;
            border: 1px solid #40516b;
            border-radius: 8px;
            background: #101827;
            color: white;
        }

        button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 8px;
            background: #2878ff;
            color: white;
            cursor: pointer;
            font-size: 16px;
        }

        .error {
            color: #ff7777;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="login-box">

    <h2>GOLI GAME</h2>
    <p style="text-align:center">ورود به پنل مدیریت</p>

    <form method="POST">

        <label>نام کاربری</label>
        <input type="text" name="username" required autocomplete="username">

        <label>رمز عبور</label>
        <input type="password" name="password" required autocomplete="current-password">

        <button type="submit">ورود به مدیریت</button>

    </form>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

</div>

</body>
</html>
