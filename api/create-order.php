<?php
require_once __DIR__ . '/../config/customer.php';
header('Content-Type: application/json; charset=utf-8');
function reply($code,$data){http_response_code($code);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST') reply(405,['success'=>false,'message'=>'روش درخواست مجاز نیست.']);
if(!goli_customer_id()) reply(401,['success'=>false,'message'=>'برای ثبت سفارش ابتدا وارد حساب کاربری شو.']);
$payload=json_decode(file_get_contents('php://input'),true);
if(!is_array($payload) || !hash_equals(goli_customer_csrf(),(string)($payload['csrf']??''))) reply(403,['success'=>false,'message'=>'نشست منقضی شده؛ صفحه را تازه‌سازی کن.']);
$address=trim((string)($payload['address']??''));$note=trim((string)($payload['note']??''));$items=$payload['items']??[];
if(mb_strlen($address)<10 || mb_strlen($address)>1500) reply(422,['success'=>false,'message'=>'آدرس کامل را وارد کن.']);
if(!is_array($items)||count($items)<1||count($items)>30) reply(422,['success'=>false,'message'=>'سبد خرید معتبر نیست.']);
$customer=$pdo->prepare("SELECT id,full_name,phone,account_status FROM users WHERE id=? LIMIT 1");$customer->execute([goli_customer_id()]);$u=$customer->fetch();
if(!$u || $u['account_status']!=='active') reply(403,['success'=>false,'message'=>'حساب کاربری فعال نیست.']);
try{
 $pdo->beginTransaction();$normalized=[];$subtotal=0;
 foreach($items as $it){$id=(int)($it['id']??0);$qty=(int)($it['qty']??0);if($id<1||$qty<1||$qty>10)throw new RuntimeException('تعداد یا شناسه یکی از کالاها معتبر نیست.');
  $q=$pdo->prepare('SELECT id,name,price,stock,is_active FROM products WHERE id=? FOR UPDATE');$q->execute([$id]);$p=$q->fetch();if(!$p||!(int)$p['is_active'])throw new RuntimeException('یکی از محصولات دیگر در دسترس نیست.');if((int)$p['stock']<$qty)throw new RuntimeException('موجودی محصول «'.$p['name'].'» برای این تعداد کافی نیست.');
  if(isset($normalized[$id]))throw new RuntimeException('سبد خرید تکراری یا نامعتبر است.');$line=(float)$p['price']*$qty;$subtotal+=$line;$normalized[$id]=['id'=>$id,'name'=>$p['name'],'price'=>(float)$p['price'],'qty'=>$qty];
 }
 $settings=goli_settings($pdo);$shipping=(int)($settings['shipping_fee']??0);$free=(int)($settings['free_shipping_threshold']??0);if($free>0&&$subtotal>=$free)$shipping=0;$total=$subtotal+$shipping;
 $orderNo='GG'.date('ymd').strtoupper(bin2hex(random_bytes(4)));
 $ins=$pdo->prepare("INSERT INTO orders (order_number,user_id,customer_name,phone,address,total_price,status,payment_status,payment_method,customer_note,stock_reserved,stock_released) VALUES (?,?,?,?,?,?,'در انتظار پرداخت','unpaid','manual_card',?,1,0)");
 $ins->execute([$orderNo,$u['id'],$u['full_name'],$u['phone'],$address,$total,$note]);$orderId=(int)$pdo->lastInsertId();
 $oi=$pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (?,?,?,?,?)');$stock=$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?');
 foreach($normalized as $p){$oi->execute([$orderId,$p['id'],$p['name'],$p['qty'],$p['price']]);$stock->execute([$p['qty'],$p['id']]);}
 $pdo->commit();
 reply(200,['success'=>true,'order_id'=>$orderId,'order_number'=>$orderNo,'subtotal'=>$subtotal,'shipping'=>$shipping,'total'=>$total,'card_number'=>$settings['payment_card_number']??'','card_holder'=>$settings['payment_card_holder']??'','instructions'=>$settings['payment_instructions']??'پس از پرداخت، تصویر رسید را بارگذاری کن.']);
}catch(RuntimeException $e){if($pdo->inTransaction())$pdo->rollBack();reply(422,['success'=>false,'message'=>$e->getMessage()]);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Goli order create: '.$e->getMessage());reply(500,['success'=>false,'message'=>'ثبت سفارش با خطا مواجه شد. دوباره تلاش کن.']);}
