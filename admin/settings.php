<?php
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['admin_csrf'])) { $_SESSION['admin_csrf'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['admin_csrf'];
$fields = [
    'store_name' => ['نام فروشگاه', 'GOLI GAME', 'text'],
    'store_tagline' => ['شعار فروشگاه', 'فروشگاه تخصصی دنیای گیمینگ', 'text'],
    'support_phone' => ['شماره تماس پشتیبانی', '', 'text'],
    'support_email' => ['ایمیل پشتیبانی', '', 'email'],
    'store_address' => ['آدرس فروشگاه', '', 'textarea'],
    'payment_card_number' => ['شماره کارت دریافت وجه', '6219861884572339', 'text'],
    'payment_card_holder' => ['نام صاحب کارت', 'سوسن کامرانی', 'text'],
    'payment_instructions' => ['راهنمای پرداخت', 'پس از واریز، تصویر رسید را در صفحه سفارش بارگذاری کنید. سفارش پس از بررسی مدیر تأیید می‌شود.', 'textarea'],
    'shipping_fee' => ['هزینه ارسال (تومان)', '0', 'number'],
    'free_shipping_threshold' => ['حداقل مبلغ ارسال رایگان (تومان)', '0', 'number'],
    'maintenance_mode' => ['حالت تعمیر و نگهداری (0 یا 1)', '0', 'number'],
];
$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) { http_response_code(403); exit('درخواست نامعتبر است.'); }
    try {
        $pdo->beginTransaction();
        $save = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($fields as $key => [$label, $default, $type]) {
            $value = trim((string)($_POST[$key] ?? ''));
            if (in_array($key, ['shipping_fee','free_shipping_threshold'], true)) {
                if (!preg_match('/^\d{1,12}$/', $value)) { throw new RuntimeException($label . ' باید عدد صحیح نامنفی باشد.'); }
            }
            if ($key === 'maintenance_mode' && !in_array($value, ['0','1'], true)) { throw new RuntimeException('حالت تعمیر و نگهداری فقط ۰ یا ۱ است.'); }
            if ($key === 'payment_card_number' && $value !== '' && !preg_match('/^[0-9۰-۹\s-]{16,26}$/u', $value)) { throw new RuntimeException('شماره کارت واردشده معتبر به نظر نمی‌رسد.'); }
            if ($key === 'support_email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('ایمیل پشتیبانی معتبر نیست.'); }
            if (mb_strlen($value) > 2000) { throw new RuntimeException($label . ' بیش از حد طولانی است.'); }
            $save->execute([$key, $value]);
        }
        $pdo->commit();
        $notice = 'تنظیمات فروشگاه با موفقیت ذخیره شد.';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'ذخیره تنظیمات انجام نشد. ساختار دیتابیس را بررسی کنید.';
        error_log('Goli admin settings: ' . $e->getMessage());
    }
}
$stored = [];
$q = $pdo->query('SELECT setting_key, setting_value FROM settings');
foreach ($q->fetchAll() as $row) $stored[$row['setting_key']] = $row['setting_value'];
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>تنظیمات فروشگاه | GOLI GAME</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:28px;background:#101827;color:#fff;font-family:Tahoma,sans-serif}.wrap{max-width:1000px;margin:auto}.top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}.top a,.btn{background:#2878ff;color:#fff;padding:11px 16px;border:0;border-radius:8px;text-decoration:none;cursor:pointer}.panel{background:#1c293b;border:1px solid #293c55;border-radius:15px;padding:24px;margin-top:22px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px}.field label{display:block;color:#b9c9df;margin-bottom:8px}.field input,.field textarea{width:100%;padding:13px;border-radius:8px;border:1px solid #40516b;background:#101827;color:#fff;font:inherit}.field textarea{min-height:90px;resize:vertical}.hint{color:#93a6c0;font-size:12px;line-height:1.9}.notice,.error{padding:12px;border-radius:8px;margin-top:15px}.notice{background:#124a38}.error{background:#642d35}.section-title{color:#78aaff;margin:4px 0 18px}.actions{display:flex;gap:12px;align-items:center;margin-top:24px;flex-wrap:wrap}@media(max-width:600px){body{padding:16px}.panel{padding:17px}}
</style></head><body><main class="wrap"><div class="top"><div><h1>تنظیمات فروشگاه</h1><p class="hint">اطلاعات عمومی، پرداخت و ارسال را از این قسمت مدیریت کن.</p></div><a href="dashboard.php">بازگشت به داشبورد</a></div>
<?php if($notice):?><div class="notice"><?=e($notice)?></div><?php endif;?><?php if($error):?><div class="error"><?=e($error)?></div><?php endif;?>
<form method="post" class="panel"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><h2 class="section-title">اطلاعات عمومی</h2><div class="grid">
<?php foreach($fields as $key=>[$label,$default,$type]): if(in_array($key,['payment_card_number','payment_card_holder','payment_instructions','shipping_fee','free_shipping_threshold','maintenance_mode'],true)) continue; $value=$stored[$key]??$default; ?><div class="field"><label for="<?=e($key)?>"><?=e($label)?></label><?php if($type==='textarea'):?><textarea id="<?=e($key)?>" name="<?=e($key)?>"><?=e($value)?></textarea><?php else:?><input id="<?=e($key)?>" type="<?=e($type)?>" name="<?=e($key)?>" value="<?=e($value)?>"><?php endif;?></div><?php endforeach;?></div>
<h2 class="section-title" style="margin-top:30px">اطلاعات پرداخت کارت‌به‌کارت</h2><div class="grid">
<?php foreach(['payment_card_number','payment_card_holder'] as $key): [$label,$default,$type]=$fields[$key];?><div class="field"><label for="<?=e($key)?>"><?=e($label)?></label><input id="<?=e($key)?>" name="<?=e($key)?>" value="<?=e($stored[$key]??$default)?>" inputmode="numeric" autocomplete="off"></div><?php endforeach;?>
<div class="field" style="grid-column:1/-1"><label for="payment_instructions">راهنمای پرداخت</label><textarea id="payment_instructions" name="payment_instructions"><?=e($stored['payment_instructions']??$fields['payment_instructions'][1])?></textarea></div></div>
<h2 class="section-title" style="margin-top:30px">ارسال و وضعیت فروشگاه</h2><div class="grid"><?php foreach(['shipping_fee','free_shipping_threshold','maintenance_mode'] as $key): [$label,$default]=$fields[$key];?><div class="field"><label for="<?=e($key)?>"><?=e($label)?></label><input type="number" min="0" step="1" id="<?=e($key)?>" name="<?=e($key)?>" value="<?=e($stored[$key]??$default)?>"></div><?php endforeach;?></div>
<p class="hint">نکته: حالت تعمیر و نگهداری فعلاً فقط مقدار تنظیم را ذخیره می‌کند؛ تا وقتی در سمت فروشگاه پیاده‌سازی نشده، به‌تنهایی سایت را از دسترس خارج نمی‌کند.</p><div class="actions"><button class="btn" type="submit">ذخیره همه تنظیمات</button><span class="hint">آخرین ذخیره‌سازی در دیتابیس ثبت می‌شود.</span></div></form></main></body></html>
