<?php
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!hash_equals($_SESSION['admin_csrf'], $_POST['csrf']??'')) { http_response_code(403); exit('درخواست نامعتبر است.'); }
 $current=$_POST['current_password']??''; $new=$_POST['new_password']??''; $confirm=$_POST['confirm_password']??'';
 $q=$pdo->prepare('SELECT password_hash FROM admins WHERE id=?'); $q->execute([$_SESSION['admin_id']]); $admin=$q->fetch();
 if (!$admin || !password_verify($current,$admin['password_hash'])) $error='رمز فعلی صحیح نیست.';
 elseif (strlen($new)<12 || !preg_match('/[A-Za-z]/',$new) || !preg_match('/[0-9]/',$new)) $error='رمز جدید باید حداقل ۱۲ کاراکتر و ترکیبی از حروف و عدد باشد.';
 elseif ($new!==$confirm) $error='تکرار رمز جدید با رمز واردشده یکسان نیست.';
 else { $u=$pdo->prepare('UPDATE admins SET password_hash=? WHERE id=?'); $u->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['admin_id']]); session_regenerate_id(true); $success='رمز مدیریت با موفقیت تغییر کرد.'; }
}
function esc($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>تغییر رمز مدیریت</title><style>*{box-sizing:border-box}body{margin:0;background:#101827;color:#fff;font-family:Tahoma;padding:25px}.box{max-width:520px;margin:40px auto;background:#1c293b;padding:28px;border-radius:15px}.field{margin:16px 0}label{display:block;margin-bottom:8px;color:#b9c9df}input{width:100%;padding:13px;border:1px solid #40516b;background:#101827;color:white;border-radius:8px}button,a{display:inline-block;padding:12px 18px;border:0;border-radius:8px;background:#2878ff;color:#fff;text-decoration:none;cursor:pointer}.msg{padding:12px;background:#642d35;border-radius:8px}.ok{background:#124a38}</style></head><body><main class="box"><h1>تغییر رمز مدیریت</h1><p>برای امنیت پنل، از رمز طولانی و غیرتکراری استفاده کن.</p><?php if($error):?><p class="msg"><?=esc($error)?></p><?php endif;?><?php if($success):?><p class="msg ok"><?=esc($success)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=esc($_SESSION['admin_csrf'])?>"><div class="field"><label>رمز فعلی</label><input type="password" name="current_password" required autocomplete="current-password"></div><div class="field"><label>رمز جدید</label><input type="password" name="new_password" required minlength="12" autocomplete="new-password"></div><div class="field"><label>تکرار رمز جدید</label><input type="password" name="confirm_password" required minlength="12" autocomplete="new-password"></div><button type="submit">تغییر رمز</button> <a href="dashboard.php">بازگشت</a></form></main></body></html>
