<?php
require '_bootstrap.php';
try{
 $uid=require_user($pdo);
 $q=$pdo->prepare('SELECT s.symbol,s.name,s.market,s.price,p.quantity,p.average_price,(s.price-p.average_price)*p.quantity AS unrealized_pnl FROM portfolios p JOIN stocks s ON s.id=p.stock_id WHERE p.user_id=? ORDER BY s.symbol');$q->execute([$uid]);$holdings=$q->fetchAll();
 $u=$pdo->prepare('SELECT cash_balance FROM users WHERE id=?');$u->execute([$uid]);
 $fx=(float)(getenv('USD_IDR_RATE')?:16000);$value=0;$unrealized=0;foreach($holdings as &$h){$rate=$h['market']==='US'?$fx:1;$h['market_value_native']=(float)$h['price']*(int)$h['quantity'];$h['market_value_idr']=$h['market_value_native']*$rate;$h['unrealized_pnl_idr']=(float)$h['unrealized_pnl']*$rate;$value+=$h['market_value_idr'];$unrealized+=$h['unrealized_pnl_idr'];}unset($h);
 $r=$pdo->prepare('SELECT COALESCE(SUM(t.realized_pnl*CASE WHEN s.market="US" THEN ? ELSE 1 END),0) FROM transactions t JOIN stocks s ON s.id=t.stock_id WHERE t.user_id=? AND t.side="SELL"');$r->execute([$fx,$uid]);
 respond(['success'=>true,'cash_idr'=>(float)$u->fetchColumn(),'holdings_value_idr'=>$value,'unrealized_pnl_idr'=>$unrealized,'realized_pnl_idr'=>(float)$r->fetchColumn(),'usd_idr_rate'=>$fx,'holdings'=>$holdings]);
}catch(Throwable $e){respond(['success'=>false,'error'=>'Unable to load portfolio.'],500);}
