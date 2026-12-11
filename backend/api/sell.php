<?php
require '_bootstrap.php';require_once __DIR__.'/../services/TransactionService.php';
try{$uid=require_user($pdo);$b=body();$phone=(string)($b['phone']??'');$order=TransactionService::create($pdo,$uid,strtoupper(trim((string)($b['symbol']??''))),'SELL',(int)($b['quantity']??0),$phone,filter_var($b['consent']??false,FILTER_VALIDATE_BOOLEAN));respond(['success'=>true]+$order,201);}
catch(InvalidArgumentException $e){respond(['success'=>false,'error'=>$e->getMessage()],422);}
catch(RuntimeException $e){if($e instanceof PDOException){error_log('STOCKX SELL DB: '.$e->getMessage());respond(['success'=>false,'error'=>'Database operation failed.'],500);}respond(['success'=>false,'error'=>$e->getMessage()],409);}
catch(Throwable $e){error_log('STOCKX SELL: '.$e->getMessage());respond(['success'=>false,'error'=>'Unable to create pending order.'],500);}
