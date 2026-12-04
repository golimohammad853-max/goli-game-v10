<?php
require_once __DIR__ . '/../config/customer.php';
header('Content-Type: application/json; charset=utf-8');
function out($c,$d){http_response_code($c);echo json_encode($d,JSON_UNESCAPED_UNICODE);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')out(405,['success'=>false,'message'=>'درخواست نامعتبر است.']);
if(!goli_customer_id())out(401,['success'=>false,'message'=>'ابتدا وارد حساب شو.']);
goli_check_customer_csrf();$id=filter_input(INPUT_POST,'order_id',FILTER_VALIDATE_INT);if(!$id)out(422,['success'=>false,'message'=>'شماره سفارش معتبر نیست.']);
$f=$_FILES['receipt']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK)out(422,['success'=>false,'message'=>'تصویر رسید را انتخاب کن.']);if($f['size']>4*1024*1024)out(422,['success'=>false,'message'=>'حجم تصویر باید حداکثر ۴ مگابایت باشد.']);
$fi=new finfo(FILEINFO_MIME_TYPE);$mime=$fi->file($f['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;if(!$ext||@getimagesize($f['tmp_name'])===false)out(422,['success'=>false,'message'=>'فقط تصویر JPG، PNG یا WEBP قابل قبول است.']);
$q=$pdo->prepare("SELECT id,payment_status,status FROM orders WHERE id=? AND user_id=? LIMIT 1");$q->execute([$id,goli_customer_id()]);$order=$q->fetch();if(!$order)out(404,['success'=>false,'message'=>'سفارش پیدا نشد.']);if($order['status']==='لغو شده')out(409,['success'=>false,'message'=>'این سفارش لغو شده و امکان بارگذاری رسید ندارد.']);if($order['payment_status']==='paid')out(409,['success'=>false,'message'=>'پرداخت این سفارش قبلاً تأیید شده است.']);
$dir=dirname(__DIR__).'/private_uploads/receipts';if(!is_dir($dir)&&!mkdir($dir,0750,true))out(500,['success'=>false,'message'=>'ساخت پوشه رسید ناموفق بود.']);$name=bin2hex(random_bytes(24)).'.'.$ext;$target=$dir.'/'.$name;if(!move_uploaded_file($f['tmp_name'],$target))out(500,['success'=>false,'message'=>'ذخیره رسید انجام نشد.']);
$relative='private_uploads/receipts/'.$name;
try{$up=$pdo->prepare("UPDATE orders SET receipt_path=?,payment_submitted_at=NOW(),payment_status='pending_review' WHERE id=? AND user_id=?");$up->execute([$relative,$id,goli_customer_id()]);}catch(Throwable $e){@unlink($target);error_log('Goli receipt db: '.$e->getMessage());out(500,['success'=>false,'message'=>'ثبت رسید در سفارش انجام نشد.']);}
out(200,['success'=>true,'message'=>'رسید با موفقیت ثبت شد و برای بررسی مدیر ارسال شد.']);
