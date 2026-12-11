/* WhatsApp transaction notifications. Real automatic delivery requires the authenticated PHP backend + Meta Cloud API. */
window.WhatsApp={
 notify(tx){
  const cfg=Store.data.settings||{};
  const phone=String(Store.data.user.whatsapp||'').replace(/\D/g,'');
  const consent=!!Store.data.user.whatsappConsent;
  const cipherName=tx.type==='BUY'?'Rail Fence Cipher':'Columnar Transposition Cipher';
  const message=[
   `STOCKX — KONFIRMASI TRANSAKSI ${tx.type}`,
   '',
   `Order ${tx.type==='BUY'?'pembelian':'penjualan'} ${tx.symbol} kamu berstatus PENDING. Order belum dieksekusi.`,
   `Saham: ${tx.symbol}`,
   `Jumlah: ${tx.qty} saham`,
   `Harga: ${money(tx.price,tx.market)}`,
   `Total: ${money(tx.total,tx.market)}`,
   '',
   'PETUNJUK:',
   tx.clue||'Pecahkan ciphertext sesuai algoritma.',
   '',
   `KODE ${cipherName.toUpperCase()}:`,
   tx.cipher||'-',
   '',
   `Algoritma: ${tx.algorithm||cipherName}`,
   `ID Transaksi: ${tx.id}`,
   '',
   'Masukkan hasil dekripsi pada halaman Transactions di STOCKX. Order hanya diproses jika jawaban benar. Ini simulasi Paper Trading, bukan order bursa sungguhan.'
  ].join('\n');
  if(!phone||!consent){toast('Transaksi tersimpan. Nomor WhatsApp atau persetujuan notifikasi belum tersedia.');return Promise.resolve({sent:false,reason:'no_phone_or_consent'})}
  if(!cfg.apiBase||!cfg.apiToken){
   toast('Transaksi tersimpan, tetapi pesan belum terkirim. Hubungkan backend dan WhatsApp Business API di Settings.');
   return Promise.resolve({sent:false,reason:'backend_not_configured'});
  }
  return fetch(cfg.apiBase.replace(/\/$/,'')+'/api/whatsapp-webhook.php',{
   method:'POST',
   headers:{'Content-Type':'application/json','Authorization':'Bearer '+cfg.apiToken},
   body:JSON.stringify({phone,consent:true,message,transaction:tx})
  }).then(async r=>{
   const data=await r.json().catch(()=>({success:false,error:'Respons server tidak valid'}));
   if(!r.ok||!data.success)throw new Error(data.error||'Pengiriman WhatsApp gagal');
   toast('Pesan konfirmasi dan kode cipher berhasil dikirim ke WhatsApp.');
   return {sent:true,data};
  }).catch(e=>{
   toast('Transaksi tersimpan, tetapi WhatsApp gagal dikirim: '+e.message);
   return {sent:false,error:e.message};
  });
 }
};
