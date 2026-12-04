<?php
require_once __DIR__ . '/../config/session.php';
if(empty($_SESSION['admin_id'])){header('Location: login.php');exit;}
require_once __DIR__ . '/../config/database.php';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$q=$pdo->prepare('SELECT receipt_path,order_number FROM orders WHERE id=? LIMIT 1');$q->execute([$id?:0]);$o=$q->fetch();if(!$o||!is_string($o['receipt_path'])||!str_starts_with($o['receipt_path'],'private_uploads/receipts/')){http_response_code(404);exit('رسید پیدا نشد.');}
$base=realpath(__DIR__.'/../private_uploads/receipts');$file=realpath(__DIR__.'/../'.$o['receipt_path']);if(!$base||!$file||!str_starts_with($file,$base.DIRECTORY_SEPARATOR)||!is_file($file)){http_response_code(404);exit('فایل رسید در دسترس نیست.');}
$fi=new finfo(FILEINFO_MIME_TYPE);$mime=$fi->file($file);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(415);exit('نوع فایل مجاز نیست.');}
header('Content-Type: '.$mime);header('Content-Length: '.filesize($file));header('Content-Disposition: inline; filename="receipt-'.$id.'.'.pathinfo($file,PATHINFO_EXTENSION).'"');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');readfile($file);
