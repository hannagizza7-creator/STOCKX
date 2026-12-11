<?php
require '_bootstrap.php';
try{$uid=require_user($pdo);$q=$pdo->prepare('SELECT t.id,t.side,t.quantity,t.price,t.total,t.cash_amount,t.fx_rate,t.realized_pnl,t.clue,t.ciphertext,t.cipher_algorithm,t.created_at,s.symbol,s.market FROM transactions t JOIN stocks s ON s.id=t.stock_id WHERE t.user_id=? ORDER BY t.id DESC LIMIT 200');$q->execute([$uid]);respond(['success'=>true,'transactions'=>$q->fetchAll()]);}catch(Throwable $e){respond(['success'=>false,'error'=>'Unable to load transactions.'],500);}
