<?php
declare(strict_types=1);
require_once __DIR__.'/RailFence.php'; require_once __DIR__.'/Columnar.php'; require_once __DIR__.'/ClueGenerator.php';
require_once __DIR__.'/WhatsAppService.php';
final class TransactionService {
 private static function message(array $o): string {
  $alg=$o['side']==='BUY'?'Rail Fence Cipher (3 rails)':'Columnar Transposition Cipher (key STOCK)';
  $how=$o['side']==='BUY'
   ? "Cara: bayangkan 3 rel zig-zag, tulis huruf mengikuti pola turun-naik, lalu baca tiap rel dari atas ke bawah. Untuk dekripsi, susun kembali pola 3 rel."
   : "Cara: saat enkripsi, tulis kalimat asli per baris di bawah kunci STOCK, lalu baca kolom menurut urutan alfabet kunci (C, K, O, S, T). Untuk dekripsi, isi kembali kolom sesuai urutan tersebut, lalu baca tabel per baris. Kunci: STOCK.";
  return "Salam dari admin STOCKX!\n\n"
   ."Ada Cipher Challenge untuk order kamu.\n"
   ."Order ID: {$o['id']}\n"
   ."Saham: {$o['symbol']} ({$o['name']})\n"
   ."Jenis transaksi: {$o['side']}\n"
   ."Jumlah: {$o['quantity']} saham\n\n"
   ."CIPHER TEXT:\n{$o['ciphertext']}\n\n"
   ."Algoritma: {$alg}\n{$how}\n\n"
   ."Buka STOCKX > Transactions, pecahkan kode, lalu masukkan kalimat hasil dekripsi. Jangan kirim jawaban melalui WhatsApp. Order tetap PENDING sampai jawaban benar diverifikasi. Setiap order memiliki kalimat rahasia yang berbeda.";
 }
 public static function create(PDO $pdo,int $user,string $symbol,string $side,int $qty,string $phone,bool $consent): array {
  if(!in_array($side,['BUY','SELL'],true)||$qty<1||$qty>10000000)throw new InvalidArgumentException('Jenis atau jumlah order tidak valid.');
  if(!$consent)throw new InvalidArgumentException('Persetujuan pengiriman WhatsApp wajib diberikan.');
  $phone=preg_replace('/\D+/','',$phone);
  if(strlen($phone)<8||strlen($phone)>15)throw new InvalidArgumentException('Nomor WhatsApp harus 8–15 digit dengan kode negara.');
  $pdo->beginTransaction();
  try {
   $q=$pdo->prepare('SELECT id,name,market,price FROM stocks WHERE symbol=? AND active=1 FOR UPDATE');$q->execute([$symbol]);$s=$q->fetch();if(!$s)throw new RuntimeException('Saham tidak ditemukan.');
   $u=$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$u->execute([$user]);if(!$u->fetch())throw new RuntimeException('Pengguna tidak ditemukan.');
   if($side==='SELL'){$p=$pdo->prepare('SELECT quantity FROM portfolios WHERE user_id=? AND stock_id=? FOR UPDATE');$p->execute([$user,$s['id']]);$h=$p->fetch();$reserved=$pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM orders WHERE user_id=? AND stock_id=? AND side='SELL' AND status='PENDING'");$reserved->execute([$user,$s['id']]);if(!$h||((int)$h['quantity']-(int)$reserved->fetchColumn())<$qty)throw new RuntimeException('Saham tersedia tidak mencukupi setelah memperhitungkan order SELL yang masih PENDING.');}
   $pdo->prepare("INSERT INTO user_settings(user_id,whatsapp_number,whatsapp_consent,language,theme) VALUES(?,?,1,'id','dark') ON DUPLICATE KEY UPDATE whatsapp_number=VALUES(whatsapp_number),whatsapp_consent=1")->execute([$user,$phone]);
   $sentence=ClueGenerator::random($pdo);
   if($side==='BUY'){$cipher=RailFence::encrypt($sentence,3);$alg='RAIL_FENCE';$params=['rails'=>3];}
   else{$cipher=Columnar::encrypt($sentence,'STOCK');$alg='COLUMNAR_TRANSPOSITION';$params=['key'=>'STOCK'];}
   $pdo->prepare("INSERT INTO orders(user_id,stock_id,side,quantity,price,status,whatsapp_phone) VALUES(?,?,?,?,?,'PENDING',?)")->execute([$user,$s['id'],$side,$qty,$s['price'],$phone]);
   $id=(int)$pdo->lastInsertId();
   $pdo->prepare('INSERT INTO cipher_challenges(order_id,original_sentence,cipher_text,cipher_type,cipher_parameters,verification_status) VALUES(?,?,?,?,?,?)')->execute([$id,$sentence,$cipher,$alg,json_encode($params),'PENDING']);
   $pdo->prepare("INSERT INTO whatsapp_logs(user_id,order_id,phone,message,status) VALUES(?,?,?,?, 'QUEUED')")->execute([$user,$id,$phone,'']);
   $pdo->commit();
  } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  $wa=self::send($pdo,$user,$id);
  foreach(self::list($pdo,$user) as $created)if((int)$created['id']===$id)return ['order'=>$created,'whatsapp'=>$wa];
  throw new RuntimeException('Order berhasil dibuat tetapi gagal dimuat kembali.');
 }
 public static function send(PDO $pdo,int $user,int $id): array {
  $q=$pdo->prepare('SELECT o.id,o.side,o.quantity,o.whatsapp_phone,s.symbol,s.name,c.cipher_text FROM orders o JOIN stocks s ON s.id=o.stock_id JOIN cipher_challenges c ON c.order_id=o.id WHERE o.id=? AND o.user_id=? AND o.status="PENDING"');$q->execute([$id,$user]);$o=$q->fetch();if(!$o)throw new RuntimeException('Order PENDING tidak ditemukan.');
  $message=self::message($o);$cfg=require __DIR__.'/../config/whatsapp.php';
  $result=WhatsAppService::send($o['whatsapp_phone'],$message);
  $status=$result['sent']?'SENT':'FAILED';$msgId=$result['message_id']??null;
  $pdo->prepare('INSERT INTO whatsapp_logs(user_id,order_id,phone,message,status,message_id,response_json) VALUES(?,?,?,?,?,?,?)')->execute([$user,$id,$o['whatsapp_phone'],$message,$status,$msgId,json_encode($result)]);
  return ['sent'=>$result['sent'],'status'=>$status,'message_id'=>$msgId,'error'=>$result['error']??$result['reason']??null];
 }
 public static function verify(PDO $pdo,int $user,int $id,string $answer): array {
  $pdo->beginTransaction();
  try {
   $q=$pdo->prepare('SELECT o.*,s.symbol,s.name,s.market,c.original_sentence,c.verification_status FROM orders o JOIN stocks s ON s.id=o.stock_id JOIN cipher_challenges c ON c.order_id=o.id WHERE o.id=? AND o.user_id=? FOR UPDATE');$q->execute([$id,$user]);$o=$q->fetch();
   if(!$o)throw new RuntimeException('Order tidak ditemukan.');
   if($o['status']==='DONE')throw new RuntimeException('Order ini sudah dieksekusi.');
   if($o['status']!=='PENDING')throw new RuntimeException('Order tidak berstatus PENDING.');
   if(!hash_equals(ClueGenerator::normalize($o['original_sentence']),ClueGenerator::normalize($answer))){$pdo->commit();return ['correct'=>false,'status'=>'PENDING'];}
   $u=$pdo->prepare('SELECT cash_balance FROM users WHERE id=? FOR UPDATE');$u->execute([$user]);$cash=(float)$u->fetchColumn();
   $fx=(float)(getenv('USD_IDR_RATE')?:16000);if($fx<1000||$fx>100000)throw new RuntimeException('Konfigurasi kurs USD/IDR tidak valid.');
   $total=(float)$o['price']*(int)$o['quantity'];$cashAmount=$o['market']==='US'?$total*$fx:$total;$p=$pdo->prepare('SELECT quantity,average_price FROM portfolios WHERE user_id=? AND stock_id=? FOR UPDATE');$p->execute([$user,$o['stock_id']]);$h=$p->fetch();$pnl=null;
   if($o['side']==='BUY'){
    if($cash<$cashAmount)throw new RuntimeException('Saldo virtual tidak mencukupi untuk mengeksekusi order BUY.');
    $pdo->prepare('UPDATE users SET cash_balance=cash_balance-? WHERE id=?')->execute([$cashAmount,$user]);
    if($h){$new=(int)$h['quantity']+(int)$o['quantity'];$avg=(((float)$h['average_price']*(int)$h['quantity'])+$total)/$new;$pdo->prepare('UPDATE portfolios SET quantity=?,average_price=? WHERE user_id=? AND stock_id=?')->execute([$new,$avg,$user,$o['stock_id']]);}
    else $pdo->prepare('INSERT INTO portfolios(user_id,stock_id,quantity,average_price) VALUES(?,?,?,?)')->execute([$user,$o['stock_id'],$o['quantity'],$o['price']]);
   } else {
    if(!$h||(int)$h['quantity']<(int)$o['quantity'])throw new RuntimeException('Kepemilikan saham tidak lagi mencukupi untuk SELL.');
    $pnl=($total-(float)$h['average_price']*(int)$o['quantity']);$left=(int)$h['quantity']-(int)$o['quantity'];
    if($left===0)$pdo->prepare('DELETE FROM portfolios WHERE user_id=? AND stock_id=?')->execute([$user,$o['stock_id']]);else $pdo->prepare('UPDATE portfolios SET quantity=? WHERE user_id=? AND stock_id=?')->execute([$left,$user,$o['stock_id']]);
    $pdo->prepare('UPDATE users SET cash_balance=cash_balance+? WHERE id=?')->execute([$cashAmount,$user]);
   }
   $c=$pdo->prepare('SELECT cipher_text,cipher_type FROM cipher_challenges WHERE order_id=?');$c->execute([$id]);$ch=$c->fetch();
   $pdo->prepare('INSERT INTO transactions(user_id,stock_id,side,quantity,price,total,cash_amount,fx_rate,realized_pnl,clue,ciphertext,cipher_algorithm) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$user,$o['stock_id'],$o['side'],$o['quantity'],$o['price'],$total,$cashAmount,$fx,$pnl,'Cipher challenge solved',$ch['cipher_text'],$ch['cipher_type']]);$transactionId=(int)$pdo->lastInsertId();
   $pdo->prepare("UPDATE orders SET status='DONE',solved_at=NOW() WHERE id=? AND status='PENDING'")->execute([$id]);if($pdo->rowCount()!==1)throw new RuntimeException('Order telah diproses oleh permintaan lain.');
   $pdo->prepare("UPDATE cipher_challenges SET verification_status='SOLVED',solved_at=NOW() WHERE order_id=?")->execute([$id]);
   $pdo->commit();return ['correct'=>true,'status'=>'DONE','transaction_id'=>$transactionId];
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
 public static function list(PDO $pdo,int $user): array {
  $q=$pdo->prepare('SELECT o.id,o.side,o.quantity,o.price,o.status,o.created_at,s.symbol,s.name,s.market,c.cipher_text,c.cipher_type,c.cipher_parameters,c.verification_status,(SELECT w.status FROM whatsapp_logs w WHERE w.order_id=o.id ORDER BY w.id DESC LIMIT 1) whatsapp_status FROM orders o JOIN stocks s ON s.id=o.stock_id JOIN cipher_challenges c ON c.order_id=o.id WHERE o.user_id=? ORDER BY o.id DESC');$q->execute([$user]);return $q->fetchAll();
 }
}