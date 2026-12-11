<?php
require '_bootstrap.php';
try{
 $uid=require_user($pdo);
 if($_SERVER['REQUEST_METHOD']==='GET'){$q=$pdo->prepare('SELECT u.name,u.email,u.cash_balance,s.whatsapp_number,s.whatsapp_consent,s.language,s.theme FROM users u LEFT JOIN user_settings s ON s.user_id=u.id WHERE u.id=?');$q->execute([$uid]);respond(['success'=>true,'settings'=>$q->fetch()]);}
 if($_SERVER['REQUEST_METHOD']!=='POST')respond(['success'=>false,'error'=>'Method not allowed'],405);
 $b=body();$name=trim($b['name']??'');$phone=preg_replace('/\D+/','',$b['whatsapp_number']??'');$consent=filter_var($b['whatsapp_consent']??false,FILTER_VALIDATE_BOOLEAN);$lang=($b['language']??'id')==='en'?'en':'id';$theme=($b['theme']??'dark')==='light'?'light':'dark';
 if($name!==''&&(strlen($name)<2||strlen($name)>120))respond(['success'=>false,'error'=>'Nama harus 2–120 karakter.'],422);
 if($phone!==''&&(strlen($phone)<8||strlen($phone)>15))respond(['success'=>false,'error'=>'Nomor WhatsApp harus format internasional 8–15 digit.'],422);
 $pdo->beginTransaction();if($name!=='')$pdo->prepare('UPDATE users SET name=? WHERE id=?')->execute([$name,$uid]);$pdo->prepare('INSERT INTO user_settings(user_id,whatsapp_number,whatsapp_consent,language,theme) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE whatsapp_number=VALUES(whatsapp_number),whatsapp_consent=VALUES(whatsapp_consent),language=VALUES(language),theme=VALUES(theme)')->execute([$uid,$phone,$consent?1:0,$lang,$theme]);$pdo->commit();respond(['success'=>true]);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();respond(['success'=>false,'error'=>'Unable to save settings.'],500);}
