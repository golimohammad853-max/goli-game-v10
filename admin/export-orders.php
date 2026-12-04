<?php
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';
$stmt=$pdo->query('SELECT order_number,customer_name,phone,address,total_price,status,payment_status,created_at FROM orders ORDER BY id DESC');
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="goli-game-orders-' . date('Y-m-d') . '.csv"');
header('X-Content-Type-Options: nosniff');
$out=fopen('php://output','w');
fwrite($out,"\xEF\xBB\xBF");
fputcsv($out,['شماره سفارش','نام مشتری','شماره تماس','آدرس','مبلغ کل','وضعیت سفارش','وضعیت پرداخت','تاریخ ثبت']);
while($row=$stmt->fetch(PDO::FETCH_NUM)) fputcsv($out,$row);
fclose($out); exit;
