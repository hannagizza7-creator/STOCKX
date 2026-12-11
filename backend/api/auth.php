<?php
require '_bootstrap.php';
function issue_token(PDO $pdo,int $uid): array {$raw=bin2hex(random_bytes(32));$q=$pdo->prepare('INSERT INTO api_tokens(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 7 DAY))');$q->execute([$uid,hash('sha256',$raw)]);return ['token'=>$raw,'expires_in'=>604800];}
try {
 $b=body();$action=strtolower(trim($b['action']??($_GET['action']??'')));
 if($action==='register'){
  $name=trim($b['name']??'');$email=strtolower(trim($b['email']??''));$pass=(string)($b['password']??'');
  if(strlen($name)<2||strlen($name)>120||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<10)respond(['success'=>false,'error'=>'Nama, email valid, dan password minimal 10 karakter wajib diisi.'],422);
  $pdo->beginTransaction();$q=$pdo->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');$q->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();$pdo->prepare('INSERT INTO user_settings(user_id) VALUES(?)')->execute([$uid]);$token=issue_token($pdo,$uid);$pdo->commit();respond(['success'=>true,'user'=>['id'=>$uid,'name'=>$name,'email'=>$email]]+$token,201);
 }
 if($action==='login'){
  $email=strtolower(trim($b['email']??''));$pass=(string)($b['password']??'');$q=$pdo->prepare('SELECT id,name,email,password_hash FROM users WHERE email=? LIMIT 1');$q->execute([$email]);$u=$q->fetch();if(!$u||!password_verify($pass,$u['password_hash']))respond(['success'=>false,'error'=>'Email atau password salah.'],401);$token=issue_token($pdo,(int)$u['id']);respond(['success'=>true,'user'=>['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email']]]+$token);
 }
 if($action==='logout'){$uid=require_user($pdo);$h=$_SERVER['HTTP_AUTHORIZATION']??'';preg_match('/Bearer\s+(.+)/i',$h,$m);$q=$pdo->prepare('DELETE FROM api_tokens WHERE user_id=? AND token_hash=?');$q->execute([$uid,hash('sha256',$m[1])]);respond(['success'=>true]);}
 if($action==='me'){$uid=require_user($pdo);$q=$pdo->prepare('SELECT id,name,email,cash_balance,created_at FROM users WHERE id=?');$q->execute([$uid]);respond(['success'=>true,'user'=>$q->fetch()]);}
 respond(['success'=>false,'error'=>'Unknown auth action. Use register, login, logout, or me.'],400);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$code=$e instanceof PDOException&&str_contains($e->getMessage(),'Duplicate')?409:400;respond(['success'=>false,'error'=>$code===409?'Email sudah terdaftar.':'Authentication request failed.'], $code);}
