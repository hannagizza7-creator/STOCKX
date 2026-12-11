<?php
require '_bootstrap.php';
try{
 $uid=require_user($pdo);
 if($_SERVER['REQUEST_METHOD']==='GET'){$q=$pdo->prepare('SELECT s.symbol,s.name,s.market,s.price FROM watchlists w JOIN stocks s ON s.id=w.stock_id WHERE w.user_id=? ORDER BY w.created_at DESC');$q->execute([$uid]);respond(['success'=>true,'watchlist'=>$q->fetchAll()]);}
 if($_SERVER['REQUEST_METHOD']!=='POST')respond(['success'=>false,'error'=>'Method not allowed'],405);
 $b=body();$symbol=strtoupper(trim($b['symbol']??''));$action=strtolower($b['action']??'add');if(!preg_match('/^[A-Z0-9.]{1,12}$/',$symbol)||!in_array($action,['add','remove'],true))respond(['success'=>false,'error'=>'Invalid watchlist request.'],422);
 if($action==='add'){$q=$pdo->prepare('SELECT id FROM stocks WHERE symbol=? AND active=1');$q->execute([$symbol]);$id=$q->fetchColumn();if(!$id)respond(['success'=>false,'error'=>'Stock not found.'],404);$pdo->prepare('INSERT IGNORE INTO watchlists(user_id,stock_id) VALUES(?,?)')->execute([$uid,$id]);}
 else {$pdo->prepare('DELETE w FROM watchlists w JOIN stocks s ON s.id=w.stock_id WHERE w.user_id=? AND s.symbol=?')->execute([$uid,$symbol]);}
 respond(['success'=>true,'action'=>$action,'symbol'=>$symbol]);
}catch(Throwable $e){respond(['success'=>false,'error'=>'Unable to update watchlist.'],500);}
