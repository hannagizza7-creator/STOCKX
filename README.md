# STOCKX — Trade Smart. Decode Different.

STOCKX adalah **aplikasi edukasi simulasi trading saham** dengan Cipher Center Rail Fence dan Columnar Transposition. Aplikasi ini tidak mengirim order ke bursa. Harga dan candle demo dibuat secara sintetis; bukan data pasar real-time dan bukan rekomendasi investasi.

## Mode Paper Trading (V2.1)
- STOCKX dibuka dalam mode Paper Trading: seluruh dana adalah virtual, tidak ada deposit/withdrawal, dan tidak ada order yang dikirim ke broker/bursa.
- Modal awal default Rp100.000.000; pengguna dapat reset akun dengan pilihan modal virtual Rp10 juta, Rp50 juta, Rp100 juta, Rp500 juta, atau Rp1 miliar.
- Reset menghapus posisi, saldo berjalan, pending order, jurnal, dan riwayat transaksi lokal lalu memulai akun simulasi baru.
- Dashboard menampilkan modal awal, saldo virtual, nilai portofolio, total ekuitas, dan return terhadap modal awal.
- Riwayat transaksi dan CSV memberi label PAPER agar tidak tertukar dengan transaksi sungguhan.
- Data akun demo disimpan di localStorage browser; reset/clear browser dapat menghapus data dan data tidak tersinkron antar perangkat.

## Pembaruan V2
- Grafik candlestick hijau (bullish) dan merah (bearish) dengan OHLCV.
- Timeframe 1m, 5m, 15m, 1H, 4H, 1D, 1W, dan 1M.
- Overlay MA 20/50 yang bisa diaktifkan/nonaktifkan.
- Panel volume, RSI 14, dan ringkasan MACD 12/26/9.
- Ringkasan OHLC dan volume candle terakhir.
- Market movers: Top Gainers dan Top Losers.
- Tombol tambah/hapus Watchlist dari Market.
- Simulated order book Bid/Ask dengan spread indikatif (bukan antrean bursa).
- Market Order dan Limit Order; pending order dapat dibatalkan dan statusnya dicatat. Pemicu limit diperiksa saat aplikasi/halaman dibuka karena tidak ada proses server berjalan terus-menerus.
- Pengaturan Stop Loss dan Take Profit per posisi; pemicu diperiksa saat aplikasi/halaman dibuka.
- Ringkasan alokasi aset dan Trading Journal untuk mencatat alasan entry/exit dan evaluasi.
- CSV riwayat transaksi menggunakan escaping agar isi teks tidak merusak format.
- Backend: endpoint register/login/logout/me, validasi password hash, token acak yang disimpan dalam bentuk hash, dan logout token.
- Backend: saldo akun IDR mengonversi saham US menggunakan `USD_IDR_RATE` (default demo 16000), posisi menyimpan average cost, serta realized P/L penjualan.
- Backend: notifikasi WhatsApp hanya memakai nomor tersimpan setelah consent pengguna aktif.

## 1. Menjalankan frontend demo tanpa XAMPP
1. Ekstrak ZIP.
2. Buka folder `STOCKX`.
3. Buka `index.html` langsung atau gunakan VS Code Live Server.
4. Saldo, holdings, watchlist, dan transaksi demo tersimpan di `localStorage` browser.

Mode frontend ini sengaja berdiri sendiri dan tidak memerlukan PHP/MySQL. Karena itu, data lokal bukan akun server, tidak tersinkron antar perangkat, dan dapat diubah melalui browser. Jangan gunakan untuk menyimpan uang atau data finansial nyata.

## 2. Menyiapkan backend PHP + MySQL
Persyaratan: PHP 8.1+, MySQL 8+, ekstensi PDO MySQL dan cURL.

1. Buat database dan tabel dengan `database/schema.sql`.
2. Isi data instrumen dengan `database/seed_stocks.sql`.
3. Untuk database STOCKX lama, backup dahulu; jalankan `database/migration_v2.sql` jika belum pernah, lalu `database/migration_v3_cipher_orders.sql` satu kali. Jangan jalankan migration v3 pada database fresh yang dibuat dari schema.sql versi project ini.
4. Atur environment server: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `USD_IDR_RATE`, dan `STOCKX_ALLOWED_ORIGIN` (origin frontend yang diizinkan, misalnya `https://app.example.com`).
5. Jalankan dari folder proyek: `php -S 127.0.0.1:8000 -t backend`.
6. Buka frontend melalui VS Code Live Server (`index.html`). Isi Settings → Backend API Base URL dengan `http://127.0.0.1:8000` (tanpa `/api`) dan JWT STOCKX yang didapat dari endpoint login. Register/login API dapat dipanggil melalui Postman atau REST Client; belum ada halaman login backend pada UI ini.

Endpoint API:
- `POST /api/auth.php` dengan JSON `{"action":"register","name":"Nama","email":"email@example.com","password":"password-minimal-10"}`.
- `POST /api/auth.php` dengan JSON `{"action":"login","email":"email@example.com","password":"..."}`.
- `POST /api/auth.php?action=me` dengan header `Authorization: Bearer TOKEN`.
- `POST /api/auth.php` dengan JSON `{"action":"logout"}` dan Bearer token.
- `GET /api/market.php` (harga seed/demo dari database).
- `POST /api/orders.php` JSON `{"action":"create","side":"BUY|SELL","symbol":"BBCA","quantity":1,"phone":"62812...","consent":true}` serta Bearer token; order dibuat PENDING dan Cipher Challenge dikirimkan.
- `GET /api/orders.php` menampilkan order dan Cipher Text tanpa kalimat asli.
- `POST /api/orders.php` JSON `{"action":"verify","order_id":123,"answer":"kalimat hasil dekripsi"}` untuk verifikasi backend.
- `POST /api/orders.php` JSON `{"action":"retry_whatsapp","order_id":123}` untuk mengulang pengiriman tanpa membuat order baru.
- `POST /api/buy.php` dan `POST /api/sell.php` juga membuat order PENDING (butuh `phone`), bukan langsung mengeksekusi transaksi.
- `GET /api/portfolio.php` dan `GET /api/transactions.php` dengan Bearer token.
- `GET/POST /api/settings.php` untuk profil, bahasa, tema, nomor WhatsApp, dan consent.
- `GET /api/watchlist.php`; `POST /api/watchlist.php` dengan JSON `{"action":"add|remove","symbol":"BBCA"}`.

**Penting:** frontend tetap menyediakan mode demo localStorage. Jika `Backend API Base URL` dan `JWT STOCKX` di Settings terisi, BUY/SELL memakai backend dan order PENDING; jika tidak, BUY/SELL tetap memakai demo lokal yang langsung mencatat simulasi. Kedua mode tersebut terpisah. Login/register backend belum memiliki layar UI bawaan; token dapat diperoleh melalui endpoint auth lalu diisikan di Settings. PHP built-in server hanya untuk pengembangan lokal, bukan deployment produksi.

## 3. Kurs dan pencatatan transaksi
Saldo akun backend disimpan dalam IDR. Nilai transaksi saham US dihitung dalam USD lalu dikonversi untuk debit/kredit saldo menggunakan `USD_IDR_RATE`. Kolom `total` menyimpan nilai mata uang saham, sedangkan `cash_amount` menyimpan debit/kredit IDR. `fx_rate` menyimpan kurs yang dipakai. `realized_pnl` dicatat dalam mata uang saham dan endpoint portfolio mengonversinya ke IDR. Kurs default 16.000 hanya nilai demo; ganti dengan sumber kurs tepercaya sebelum pemakaian operasional.

## 4. WhatsApp Provider (Meta atau Twilio)
Backend mendukung dua provider melalui `backend/services/WhatsAppService.php`. Pilih provider dengan `provider` pada `backend/config/whatsapp.local.php` atau environment variable `WHATSAPP_PROVIDER`. Semua kredensial provider hanya disimpan di server PHP; JWT STOCKX tetap berbeda dari kredensial provider.

### Opsi A — Twilio (untuk mengganti pengiriman Meta langsung)
1. Salin `backend/config/whatsapp.local.php.example` menjadi `backend/config/whatsapp.local.php`.
2. Atur `provider` menjadi `twilio`.
3. Isi `twilio_account_sid`, `twilio_auth_token`, dan `twilio_whatsapp_from` dari Twilio Console.
4. Untuk percobaan awal, gunakan WhatsApp Sandbox sender yang ditampilkan pada Twilio Console (umumnya `whatsapp:+14155238886`). Nomor penerima harus lebih dulu mengirim kode `join ...` yang ditampilkan di halaman Sandbox. Sandbox hanya untuk pengujian dan memiliki batasan; untuk penggunaan nyata, siapkan sender WhatsApp yang telah disetujui/diaktifkan Twilio.
5. Aktifkan PHP cURL, restart server PHP, lalu buat order BUY/SELL baru. Retry pada order yang sama dapat digunakan jika pengiriman gagal.

Twilio mengirim melalui endpoint Messages API dengan HTTP Basic Auth. Backend mencatat SID pesan sebagai `message_id`; status SENT hanya jika Twilio mengembalikan HTTP sukses dan SID pesan. Status SENT berarti API menerima pesan, bukan jaminan pesan telah dibaca penerima. Status gagal dicatat dan order tetap PENDING.

### Opsi B — Meta WhatsApp Cloud API
Atur `provider` menjadi `meta`, lalu isi `token`, `phone_number_id`, `api_version`, dan bila diperlukan `template_name` serta `template_language`. Token Meta hanya boleh berada di server. Untuk pesan bisnis yang dimulai STOCKX di luar jendela layanan pelanggan, gunakan template yang telah disetujui Meta.

`backend/api/whatsapp-webhook.php` adalah endpoint pengiriman notifikasi terautentikasi aplikasi STOCKX (bukan callback webhook provider). Nomor tujuan harus valid dan consent pengguna wajib aktif. Kegagalan pengiriman dicatat FAILED dan tidak menghapus order.

## 5. Alur Cipher Challenge backend

- BUY: Rail Fence 3 rails. SELL: Columnar Transposition dengan kunci `STOCK`.
- Kalimat rahasia dipilih secara acak dari pool backend; kalimat yang belum pernah dipakai diprioritaskan dan baru dapat dipakai ulang setelah seluruh pool habis; challenge menyimpan kalimat asli, ciphertext, algoritma, parameter, dan status per order.
- Kalimat asli hanya dibaca service verifikasi backend. API list hanya mengembalikan Cipher Text dan petunjuk parameter.
- Verifikasi mengunci baris order dengan `SELECT ... FOR UPDATE`, membandingkan jawaban setelah normalisasi huruf kapital/spasi, lalu mengubah status dan melakukan debit/kredit + update portfolio + insert transaksi dalam satu transaksi database.
- Salah jawab tidak mengubah saldo/portfolio/status. Retry WhatsApp mengirim ulang notifikasi untuk order yang sama.
- Jalankan `database/migration_v3_cipher_orders.sql` untuk database lama. Schema fresh sudah mencakup tabel order/challenge/log terbaru.

## 6. Batasan yang masih ada
- Tidak ada harga real-time, data historis bursa, order book asli (order book hanya simulasi indikatif), eksekusi broker, atau transaksi uang sungguhan.
- Frontend demo belum dihubungkan ke endpoint autentikasi dan trading backend.
- Limit order dan Stop Loss/Take Profit adalah simulasi lokal; pemeriksaan pemicu tidak berjalan di background dan hanya dilakukan ketika aplikasi/halaman dirender.
- Belum ada idempotency key untuk retry order, biaya transaksi/spread eksekusi yang realistis, manajemen sesi multi-device, MFA, audit log lengkap, maupun automated integration tests.
- Pengaturan CORS default hanya wildcard untuk pengembangan; tetapkan `STOCKX_ALLOWED_ORIGIN` sebelum hosting. Gunakan HTTPS, secret manager, rate limiting, backup database, dan monitoring untuk deployment.
- Cipher klasik hanya fitur edukasi/teka-teki, bukan mekanisme keamanan finansial.


## Cipher-gated order flow

BUY and SELL orders are first saved as `PENDING_VERIFICATION`. The app generates a sentence automatically, encrypts BUY with Rail Fence (3 rails) and SELL with Columnar Transposition (key STOCK), then requests a WhatsApp notification through the configured backend. The buyer enters the decrypted sentence in Transactions. Only a correct answer executes the simulated trade. Wrong answers leave the order pending. Limit orders move to `PENDING_LIMIT` after successful cipher verification and fill when the simulated price reaches the limit. The answer is stored in local browser storage for this educational demo; this is not a secure production challenge system.

### Meta WhatsApp credentials

Copy `backend/config/whatsapp.local.php.example` to `backend/config/whatsapp.local.php` and fill in the Meta access token and the sender Phone Number ID. Keep the real `whatsapp.local.php` private and on the PHP server. The buyer's destination number is entered in the order form (international format, e.g. 62...). The Meta sender number must be registered in the WhatsApp Cloud API account. A temporary Meta token can expire; use a suitable long-lived system-user token for ongoing use. The PHP endpoint also requires the app's own valid STOCKX bearer/JWT token configured in Settings; this is separate from the Meta token.
