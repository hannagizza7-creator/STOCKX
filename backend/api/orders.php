<?php
require '_bootstrap.php';require_once __DIR__.'/../services/TransactionService.php';
try {
 $uid=require_user($pdo);$b=body();$action=strtolower((string)($b['action']??'list'));
 if($_SERVER['REQUEST_METHOD']==='GET'||$action==='list')respond(['success'=>true,'orders'=>TransactionService::list($pdo,$uid)]);
 if($action==='create'){$side=strtoupper(trim((string)($b['side']??'')));$symbol=strtoupper(trim((string)($b['symbol']??'')));$qty=filter_var($b['quantity']??null,FILTER_VALIDATE_INT);$phone=(string)($b['phone']??'');$order=TransactionService::create($pdo,$uid,$symbol,$side,(int)$qty,$phone,filter_var($b['consent']??false,FILTER_VALIDATE_BOOLEAN));respond(['success'=>true,'order'=>$order],201);}
 if($action==='verify'){$id=filter_var($b['order_id']??null,FILTER_VALIDATE_INT);if(!$id)respond(['success'=>false,'error'=>'Order ID tidak valid.'],422);$r=TransactionService::verify($pdo,$uid,(int)$id,(string)($b['answer']??''));respond(['success'=>true]+$r);}
 if($action==='retry_whatsapp'){$id=filter_var($b['order_id']??null,FILTER_VALIDATE_INT);if(!$id)respond(['success'=>false,'error'=>'Order ID tidak valid.'],422);$r=TransactionService::send($pdo,$uid,(int)$id);respond(['success'=>(bool)$r['sent'],'whatsapp'=>$r],$r['sent']?200:502);}
 respond(['success'=>false,'error'=>'Action tidak dikenal.'],400);
} catch(InvalidArgumentException $e){respond(['success'=>false,'error'=>$e->getMessage()],422);}
catch(RuntimeException $e){if($e instanceof PDOException){error_log('STOCKX orders DB: '.$e->getMessage());respond(['success'=>false,'error'=>'Database operation failed.'],500);}respond(['success'=>false,'error'=>$e->getMessage()],409);}
catch(Throwable $e){error_log('STOCKX orders: '.$e->getMessage());respond(['success'=>false,'error'=>'Terjadi kesalahan pada layanan order.'],500);}
