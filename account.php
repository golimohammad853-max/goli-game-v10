<?php
require_once __DIR__ . '/config/customer.php';
$questions = [
 'اولین بازی موردعلاقه‌ات چه بود؟',
 'اولین کنسولی که تجربه کردی چه بود؟',
 'اسم شخصیت کارتونی موردعلاقه‌ات در کودکی چه بود؟'
];
$error=''; $success='';
if (isset($_GET['logout'])) { unset($_SESSION['customer_id']); session_regenerate_id(true); header('Location: account.php?bye=1'); exit; }
if (!empty($_GET['bye'])) $success='با موفقیت از حساب خارج شدی.';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    goli_check_customer_csrf();
    $mode=$_POST['mode'] ?? 'login';
    $phone=goli_phone((string)($_POST['phone'] ?? ''));
    if (!preg_match('/^09\d{9}$/',$phone)) $error='شماره موبایل معتبر نیست. نمونه: 09123456789';
    elseif ($mode==='register') {
        $name=trim((string)($_POST['full_name'] ?? ''));
        $pass=(string)($_POST['password'] ?? ''); $confirm=(string)($_POST['confirm_password'] ?? '');
        $q1=(string)($_POST['question1'] ?? ''); $q2=(string)($_POST['question2'] ?? '');
        $a1=goli_answer((string)($_POST['answer1'] ?? '')); $a2=goli_answer((string)($_POST['answer2'] ?? ''));
        if (mb_strlen($name)<3 || mb_strlen($name)>150) $error='نام و نام خانوادگی را درست وارد کن.';
        elseif (strlen($pass)<10 || !preg_match('/[A-Za-z]/',$pass) || !preg_match('/\d/',$pass)) $error='رمز عبور باید حداقل ۱۰ کاراکتر و شامل حرف و عدد باشد.';
        elseif ($pass!==$confirm) $error='تکرار رمز عبور با رمز اصلی یکسان نیست.';
        elseif (!in_array($q1,$questions,true) || !in_array($q2,$questions,true) || $q1===$q2) $error='دو سؤال امنیتی متفاوت انتخاب کن.';
        elseif (mb_strlen($a1)<2 || mb_strlen($a2)<2) $error='پاسخ هر دو سؤال امنیتی را وارد کن.';
        else {
            $check=$pdo->prepare('SELECT id,password_hash FROM users WHERE phone=? LIMIT 1'); $check->execute([$phone]); $existing=$check->fetch();
            if ($existing && !empty($existing['password_hash'])) $error='با این شماره موبایل قبلاً حساب ساخته شده؛ وارد شو.';
            else {
                try {
                    $hash=password_hash($pass,PASSWORD_DEFAULT);$answer1=password_hash($a1,PASSWORD_DEFAULT);$answer2=password_hash($a2,PASSWORD_DEFAULT);
                    if ($existing) {
                        $ins=$pdo->prepare("UPDATE users SET full_name=?,password_hash=?,security_question_1=?,security_answer_1_hash=?,security_question_2=?,security_answer_2_hash=?,account_status='active' WHERE id=?");
                        $ins->execute([$name,$hash,$q1,$answer1,$q2,$answer2,$existing['id']]);$customerId=(int)$existing['id'];
                    } else {
                        $ins=$pdo->prepare("INSERT INTO users (full_name,phone,password_hash,security_question_1,security_answer_1_hash,security_question_2,security_answer_2_hash,account_status) VALUES (?,?,?,?,?,?,?,'active')");
                        $ins->execute([$name,$phone,$hash,$q1,$answer1,$q2,$answer2]);$customerId=(int)$pdo->lastInsertId();
                    }
                    session_regenerate_id(true); $_SESSION['customer_id']=$customerId;
                    header('Location: account.php?created=1'); exit;
                } catch (Throwable $e) { error_log('Goli customer registration: '.$e->getMessage()); $error='ثبت‌نام انجام نشد. دوباره تلاش کن.'; }
            }
        }
    } else {
        $pass=(string)($_POST['password'] ?? '');
        $st=$pdo->prepare("SELECT id,password_hash,account_status FROM users WHERE phone=? LIMIT 1"); $st->execute([$phone]); $u=$st->fetch();
        if (!$u || empty($u['password_hash']) || !password_verify($pass,$u['password_hash'])) $error='شماره موبایل یا رمز عبور اشتباه است.';
        elseif (($u['account_status'] ?? 'active')!=='active') $error='این حساب در حال حاضر غیرفعال است. با پشتیبانی تماس بگیر.';
        else { session_regenerate_id(true); $_SESSION['customer_id']=(int)$u['id']; header('Location: account.php'); exit; }
    }
}
if (!empty($_GET['created'])) $success='حساب کاربری با موفقیت ساخته شد. خوش اومدی!';
$user=null; $orders=[];
if (goli_customer_id()) {
    $st=$pdo->prepare('SELECT id,full_name,phone,email,created_at FROM users WHERE id=? LIMIT 1'); $st->execute([goli_customer_id()]); $user=$st->fetch();
    if (!$user) { unset($_SESSION['customer_id']); }
    else { $st=$pdo->prepare('SELECT id,order_number,total_price,status,payment_status,created_at FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 30'); $st->execute([$user['id']]); $orders=$st->fetchAll(); }
}
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>حساب کاربری | GOLI GAME</title><link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"><style>
*{box-sizing:border-box}body{margin:0;background:#090d19;color:#f4f6ff;font-family:Vazirmatn,sans-serif}.wrap{width:min(1050px,calc(100% - 28px));margin:35px auto}.top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}.logo{font-size:23px;font-weight:900;color:#59e1f2}.logo span{color:white}.link,button{border:0;border-radius:12px;padding:11px 16px;background:#59e1f2;color:#07101a;font-weight:800;text-decoration:none;cursor:pointer}.panel{margin-top:22px;padding:25px;border:1px solid #293650;border-radius:22px;background:linear-gradient(145deg,#141d32,#0e1424);box-shadow:0 20px 60px #0005}.tabs{display:flex;gap:9px;margin-bottom:20px}.tabs button{background:#202b43;color:#c6d3ec}.tabs button.active{background:#59e1f2;color:#07101a}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.field{display:grid;gap:7px}.field.full{grid-column:1/-1}label{font-size:12px;color:#c4cde4}input,select{width:100%;padding:13px;border-radius:11px;border:1px solid #34415d;background:#090f1d;color:white;font:inherit;outline:0}input:focus,select:focus{border-color:#59e1f2}.muted{color:#9ba9c6;font-size:12px;line-height:2}.msg{padding:12px 14px;border-radius:12px;background:#512631;margin:15px 0}.msg.ok{background:#124a38}.hidden{display:none!important}.orders{width:100%;border-collapse:collapse;min-width:650px}.orders th,.orders td{text-align:right;padding:13px;border-bottom:1px solid #293650;font-size:12px}.orders th{color:#59e1f2}.table{overflow:auto}.tag{padding:5px 9px;border-radius:20px;background:#253653;font-size:11px}.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.danger{background:#542633;color:#ffdce2}@media(max-width:650px){.grid{grid-template-columns:1fr}.field.full{grid-column:auto}.panel{padding:17px}.wrap{margin:18px auto}}
</style></head><body><main class="wrap"><div class="top"><a class="logo" href="index.php">GOLI <span>GAME</span></a><a class="link" href="index.php">بازگشت به فروشگاه</a></div>
<?php if($error):?><div class="msg"><?=goli_e($error)?></div><?php endif;?><?php if($success):?><div class="msg ok"><?=goli_e($success)?></div><?php endif;?>
<?php if($user):?><section class="panel"><div class="top"><div><h1 style="margin:0 0 5px">سلام، <?=goli_e($user['full_name'])?> 👋</h1><p class="muted">پنل حساب کاربری و پیگیری خریدهای تو</p></div><a class="link danger" href="account.php?logout=1">خروج از حساب</a></div><p class="muted">شماره موبایل: <?=goli_e($user['phone'])?> · عضویت از <?=goli_e($user['created_at'])?></p></section><section class="panel"><h2>سفارش‌های من</h2><div class="table"><table class="orders"><thead><tr><th>شماره سفارش</th><th>مبلغ</th><th>وضعیت سفارش</th><th>وضعیت پرداخت</th><th>تاریخ</th><th>جزئیات</th></tr></thead><tbody><?php foreach($orders as $o):?><tr><td><?=goli_e($o['order_number'])?></td><td><?=number_format((float)$o['total_price'])?> تومان</td><td><?=goli_e($o['status'])?></td><td><?=goli_e($o['payment_status'])?></td><td><?=goli_e($o['created_at'])?></td><td><a href="order.php?id=<?=(int)$o['id']?>">مشاهده / بارگذاری رسید</a></td></tr><?php endforeach;?><?php if(!$orders):?><tr><td colspan="6" class="muted">هنوز سفارشی ثبت نکردی.</td></tr><?php endif;?></tbody></table></div></section>
<?php else:?>
<section class="panel"><h1 style="margin-top:0">حساب GOLI GAME</h1><p class="muted">برای ثبت سفارش، پیگیری خرید و مدیریت اطلاعاتت وارد شو یا حساب جدید بساز.</p><div class="tabs"><button type="button" class="active" id="loginTab">ورود</button><button type="button" id="registerTab">حساب بساز</button></div>
<form method="post" id="loginForm"><input type="hidden" name="csrf" value="<?=goli_e(goli_customer_csrf())?>"><input type="hidden" name="mode" value="login"><div class="grid"><div class="field full"><label>شماره موبایل</label><input name="phone" inputmode="tel" placeholder="09123456789" required></div><div class="field full"><label>رمز عبور</label><input type="password" name="password" autocomplete="current-password" required></div></div><p><button type="submit">ورود به حساب</button></p><p class="muted">اگر هنوز حساب نداری، تب «حساب بساز» رو انتخاب کن.</p></form>
<form method="post" id="registerForm" class="hidden"><input type="hidden" name="csrf" value="<?=goli_e(goli_customer_csrf())?>"><input type="hidden" name="mode" value="register"><div class="grid"><div class="field"><label>نام و نام خانوادگی</label><input name="full_name" maxlength="150" required></div><div class="field"><label>شماره موبایل</label><input name="phone" inputmode="tel" placeholder="09123456789" required></div><div class="field"><label>رمز عبور (حداقل ۱۰ کاراکتر، حرف و عدد)</label><input type="password" name="password" minlength="10" autocomplete="new-password" required></div><div class="field"><label>تکرار رمز عبور</label><input type="password" name="confirm_password" minlength="10" required></div><div class="field"><label>سؤال امنیتی اول</label><select name="question1" required><option value="">انتخاب سؤال</option><?php foreach($questions as $q):?><option><?=goli_e($q)?></option><?php endforeach;?></select></div><div class="field"><label>پاسخ سؤال اول</label><input name="answer1" required></div><div class="field"><label>سؤال امنیتی دوم</label><select name="question2" required><option value="">انتخاب سؤال متفاوت</option><?php foreach($questions as $q):?><option><?=goli_e($q)?></option><?php endforeach;?></select></div><div class="field"><label>پاسخ سؤال دوم</label><input name="answer2" required></div></div><p class="muted">پاسخ‌های امنیتی به‌صورت رمزنگاری‌شده ذخیره می‌شن و برای بازیابی حساب در آینده استفاده خواهند شد.</p><button type="submit">ساخت حساب کاربری</button></form></section><?php endif;?></main>
<script>const lt=document.getElementById('loginTab'),rt=document.getElementById('registerTab'),lf=document.getElementById('loginForm'),rf=document.getElementById('registerForm');if(lt&&rt){lt.onclick=()=>{lf.classList.remove('hidden');rf.classList.add('hidden');lt.classList.add('active');rt.classList.remove('active')};rt.onclick=()=>{rf.classList.remove('hidden');lf.classList.add('hidden');rt.classList.add('active');lt.classList.remove('active')}}
</script></body></html>
