<?php
declare(strict_types=1);
final class ClueGenerator {
 private const SENTENCES = [
  'Investor cermat selalu menilai risiko sebelum membeli saham.',
  'Diversifikasi membantu menjaga keseimbangan portofolio investasi.',
  'Pergerakan pasar membutuhkan strategi dan disiplin yang konsisten.',
  'Modal investasi sebaiknya disesuaikan dengan tujuan keuangan.',
  'Harga saham dapat berubah mengikuti kondisi pasar global.',
  'Analisis fundamental membantu memahami nilai perusahaan.',
  'Manajemen risiko melindungi modal dari kerugian berlebihan.',
  'Likuiditas pasar memengaruhi kemudahan transaksi saham.',
  'Investor jangka panjang perlu menjaga kesabaran dan konsistensi.',
  'Keputusan trading harus didukung riset dan perencanaan.',
  'Volatilitas pasar membuka peluang sekaligus menghadirkan risiko.',
  'Pertumbuhan laba dapat memperkuat prospek sebuah perusahaan.',
  'Arus kas sehat menjadi salah satu fondasi bisnis berkelanjutan.',
  'Strategi investasi perlu dievaluasi sesuai perubahan kondisi ekonomi.',
  'Disiplin menentukan batas kerugian merupakan bagian penting trading.',
  'Portofolio seimbang dapat mengurangi konsentrasi risiko investasi.',
  'Perencanaan keuangan membantu investor mencapai target masa depan.',
  'Investor bijak tidak mengambil keputusan hanya karena emosi.',
  'Harga wajar saham perlu dibandingkan dengan kinerja perusahaan.',
  'Arus modal asing dapat memengaruhi pergerakan indeks saham.',
  'Target keuntungan harus sejalan dengan toleransi risiko investor.',
  'Strategi jangka panjang membutuhkan evaluasi berkala.',
  'Kinerja perusahaan tercermin melalui laporan keuangan yang sehat.',
  'Likuiditas membantu investor membeli dan menjual aset lebih mudah.',
  'Investor perlu memahami biaya sebelum melakukan transaksi.',
  'Pasar modal mempertemukan perusahaan dengan sumber pendanaan.',
  'Diversifikasi aset mengurangi ketergantungan pada satu instrumen.',
  'Keputusan investasi sebaiknya berdasarkan data yang terukur.',
  'Tren harga tidak selalu mencerminkan nilai intrinsik perusahaan.',
  'Pengelolaan modal menjadi dasar ketahanan portofolio.',
  'Rencana trading membantu menjaga keputusan tetap konsisten.',
  'Risiko pasar perlu dihitung sebelum membuka posisi baru.',
  'Pertumbuhan ekonomi dapat memengaruhi sentimen investor.',
  'Investor disiplin mengevaluasi hasil setiap transaksi.',
  'Informasi terpercaya mendukung keputusan investasi yang rasional.',
  'Kondisi global dapat memberi tekanan pada pasar domestik.',
  'Tujuan keuangan membantu menentukan strategi investasi.',
  'Keuntungan investasi selalu berkaitan dengan risiko yang diambil.'
 ];
 public static function random(PDO $pdo): string {
  $ins=$pdo->prepare('INSERT IGNORE INTO cipher_sentence_pool(sentence) VALUES(?)');
  foreach(self::SENTENCES as $s)$ins->execute([$s]);
  $q=$pdo->query('SELECT id,sentence FROM cipher_sentence_pool ORDER BY (last_used_at IS NOT NULL), last_used_at, RAND() LIMIT 1 FOR UPDATE');
  $row=$q->fetch(); if(!$row) throw new RuntimeException('Secret sentence pool is empty');
  $pdo->prepare('UPDATE cipher_sentence_pool SET last_used_at=NOW() WHERE id=?')->execute([$row['id']]);
  return $row['sentence'];
 }
 public static function normalize(string $s): string {
  $s=trim(preg_replace('/\s+/u',' ',$s) ?? $s);
  return function_exists('mb_strtolower') ? mb_strtolower($s,'UTF-8') : strtolower($s);
 }
}