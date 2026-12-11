/* Advanced Paper Trading layer. All orders and prices remain local synthetic simulation. */
(function(){
 const S=window.Store, $=id=>document.getElementById(id);
 const id=()=>crypto.randomUUID?crypto.randomUUID():String(Date.now()+Math.random());
 const fmt=(n,m)=>window.money(n,m);
 S.data.orders=S.data.orders||[];
 S.data.journal=S.data.journal||[];
 function book(s){const spread=s.market==='ID'?Math.max(1,s.price*.001):Math.max(.01,s.price*.001);return {bid:s.price-spread/2,ask:s.price+spread/2,spread}}
 window.openTrade=function(symbol,type){
  const s=stock(symbol);if(!s)return;
  const max=type==='SELL'?(S.data.holdings[symbol]?.qty||0):null;
  if(type==='SELL'&&!max){toast('Kamu belum memiliki saham ini.',true);return}
  const b=book(s);
  modal(`<div class="eyebrow">PAPER TRADING · SIMULASI</div>
  <h3>${type} ${s.symbol}</h3>
  <p>${s.name} · Harga acuan ${fmt(s.price,s.market)}</p>
  <div class="paper-orderbook"><b>SIMULATED ORDER BOOK</b><div><span class="positive">Bid ${fmt(b.bid,s.market)}</span><span class="negative">Ask ${fmt(b.ask,s.market)}</span></div><small>Spread indikatif ${fmt(b.spread,s.market)} · bukan antrean bursa nyata</small></div>
  <div class="field"><label>JENIS ORDER</label><select id="trade-kind" onchange="stockxOrderKind()"><option value="MARKET">Market Order</option><option value="LIMIT">Limit Order</option></select></div>
  <div class="field"><label>JUMLAH SAHAM</label><input id="trade-qty" type="number" min="1" step="1" value="1" ${max?'max="'+max+'"':''}></div>
  <div class="field" id="limit-price-wrap" style="display:none"><label>HARGA LIMIT (${s.market==='US'?'USD':'IDR'})</label><input id="trade-limit" type="number" min="0.01" step="any" value="${s.price}"></div>
  <div class="divider"></div>
  <div class="eyebrow">WHATSAPP KONFIRMASI</div>
  <div class="field"><label>NOMOR WHATSAPP PEMBELI (FORMAT 628xxx)</label><input id="trade-whatsapp" type="tel" inputmode="numeric" autocomplete="tel" placeholder="62812xxxxxxxx" value="${S.data.user.whatsapp||''}" required></div>
  <label class="settings-row" style="justify-content:flex-start;gap:10px"><input id="trade-wa-consent" type="checkbox" ${S.data.user.whatsappConsent?'checked':''} style="width:auto"><span><b>Setuju menerima pesan konfirmasi transaksi melalui WhatsApp.</b><small>Pesan berisi detail transaksi, kalimat petunjuk, dan kode cipher.</small></span></label>
  <div class="settings-row"><b>Harga referensi</b><b>${fmt(s.price,s.market)}</b></div>
  <div class="notice">BUY menghasilkan kode Rail Fence. SELL menghasilkan kode Columnar Transposition. Notifikasi otomatis memerlukan backend aktif dan WhatsApp Business Cloud API yang sudah dikonfigurasi.</div>
  <div class="modal-actions"><button class="button secondary" onclick="document.getElementById('modal-root').innerHTML=''">Batal</button><button class="button ${type==='SELL'?'danger':''}" onclick="stockxSubmitOrder('${symbol}','${type}')">Kirim Order</button></div>`)
}
 window.stockxOrderKind=function(){const isLimit=$('trade-kind')?.value==='LIMIT';$('limit-price-wrap').style.display=isLimit?'block':'none'};
 function makeChallenge(type){
  const buyPhrases=['BELI SAHAM DENGAN BIJAK','PANTAU PASAR SEBELUM MEMBELI','INVESTASI DIMULAI DARI RISET','JAGA MODAL DAN ATUR RISIKO'];
  const sellPhrases=['JUAL SAHAM DENGAN STRATEGI','AMBIL PROFIT SESUAI RENCANA','EVALUASI PORTOFOLIO SECARA RUTIN','KUNCI KEUNTUNGAN DENGAN DISIPLIN'];
  const solution=(type==='BUY'?buyPhrases:sellPhrases)[Math.floor(Math.random()*(type==='BUY'?buyPhrases:sellPhrases).length)];
  const clue=type==='BUY'?'Pecahkan kalimat rahasia menggunakan Rail Fence Cipher dengan 3 rails.':'Pecahkan kalimat rahasia menggunakan Columnar Transposition dengan kunci STOCK.';
  const cipher=type==='BUY'?RailFence.encrypt(solution,3):Columnar.encrypt(solution,'STOCK');
  return {solution,clue,cipher,algorithm:type==='BUY'?'Rail Fence (3 rails)':'Columnar Transposition (key: STOCK)'};
 }
 window.stockxSubmitOrder=function(symbol,type){
  try{
   const s=stock(symbol),qty=Number($('trade-qty').value),kind=$('trade-kind').value,limit=Number($('trade-limit')?.value);
   let phone=String($('trade-whatsapp')?.value||'').replace(/\D/g,'');
   if(phone.startsWith('0'))phone='62'+phone.slice(1);
   if(!/^\d{8,15}$/.test(phone))throw Error('Masukkan nomor WhatsApp valid dengan kode negara, contoh 62812xxxxxxxx.');
   if(!$('trade-wa-consent')?.checked)throw Error('Persetujuan menerima pesan WhatsApp wajib dicentang.');
   if(!Number.isInteger(qty)||qty<1)throw Error('Jumlah saham harus bilangan bulat positif.');
   if(type==='SELL'){
    const owned=S.data.holdings[symbol]?.qty||0;
    const reserved=S.data.orders.filter(o=>o.type==='SELL'&&o.symbol===symbol&&['PENDING_VERIFICATION','PENDING_LIMIT'].includes(o.status)).reduce((a,o)=>a+o.qty,0);
    if(qty>owned-reserved)throw Error('Jumlah jual melebihi saham tersedia setelah order pending.');
   }
   if(type==='BUY'&&s.price*qty* (s.market==='US'?16000:1)>S.data.user.cash)throw Error('Saldo simulasi tidak mencukupi.');
   if(kind==='LIMIT'&&(!Number.isFinite(limit)||limit<=0))throw Error('Harga limit harus lebih besar dari nol.');
   S.data.user.whatsapp=phone;S.data.user.whatsappConsent=true;
   const challenge=makeChallenge(type),order={id:id(),symbol,type,kind,qty,limit:kind==='LIMIT'?limit:null,market:s.market,phone,whatsappConsent:true,status:'PENDING_VERIFICATION',createdAt:new Date().toISOString(),...challenge,whatsappStatus:'queued'};
   S.data.orders.push(order);S.save();
   $('modal-root').innerHTML='';renderPage('transactions');
   WhatsApp.notify({...order,id:order.id,price:s.price,total:s.price*qty}).then(result=>{order.whatsappStatus=result.sent?'sent':'failed';order.whatsappError=result.error||result.reason||null;S.save();if(!result.sent)toast('Order tetap PENDING. Pesan WhatsApp gagal: '+(result.error||result.reason||'Periksa backend.'),true)});
   toast('Order dibuat. Menunggu pembeli memecahkan Cipher Text.');
  }catch(e){toast(e.message,true)}
 };
 window.stockxVerifyOrder=function(orderId){
  const o=S.data.orders.find(x=>x.id===orderId&&x.status==='PENDING_VERIFICATION');if(!o)return;
  const field=$('verify-'+orderId),answer=String(field?.value||'').toUpperCase().replace(/[^A-Z0-9]/g,'');
  const expected=String(o.solution||'').toUpperCase().replace(/[^A-Z0-9]/g,'');
  if(!answer){toast('Masukkan hasil dekripsi terlebih dahulu.',true);return}
  if(answer!==expected){o.attempts=(o.attempts||0)+1;S.save();toast('Jawaban belum tepat. Order tetap PENDING.',true);return}
  try{
   if(o.kind==='LIMIT'){
    const s=stock(o.symbol),hit=o.type==='BUY'?s.price<=o.limit:s.price>=o.limit;
    if(!hit){o.status='PENDING_LIMIT';o.verifiedAt=new Date().toISOString();S.save();renderPage('transactions');toast('Cipher benar. Verifikasi selesai, order menunggu harga limit.');return}
   }
   if(o.type==='BUY')executeBuy(o.symbol,o.qty,{challenge:o,suppressWhatsApp:true});else executeSell(o.symbol,o.qty,{challenge:o,suppressWhatsApp:true});
   o.status='FILLED';o.verifiedAt=new Date().toISOString();o.filledAt=new Date().toISOString();S.save();renderPage('transactions');toast('Jawaban benar! Order berhasil diproses.');
  }catch(e){toast(e.message,true)}
 };
 window.stockxResendCipher=function(orderId){const o=S.data.orders.find(x=>x.id===orderId&&['PENDING_VERIFICATION','PENDING_LIMIT'].includes(x.status));if(!o)return;const s=stock(o.symbol);WhatsApp.notify({...o,price:s.price,total:s.price*o.qty}).then(r=>{o.whatsappStatus=r.sent?'sent':'failed';o.whatsappError=r.error||r.reason||null;S.save();toast(r.sent?'Pesan cipher terkirim.':'Pesan gagal dikirim: '+(r.error||r.reason||''),!r.sent)})};
 window.stockxCancelOrder=function(orderId){const o=S.data.orders.find(x=>x.id===orderId&&x.status==='PENDING');if(!o)return;o.status='CANCELLED';o.cancelledAt=new Date().toISOString();S.save();renderPage('portfolio');toast('Pending order dibatalkan.')};
 window.stockxProcessOrders=function(){let changed=false;for(const o of S.data.orders){if(o.status!=='PENDING_LIMIT')continue;const s=stock(o.symbol);if(!s)continue;const hit=o.type==='BUY'?s.price<=o.limit:s.price>=o.limit;if(!hit)continue;try{if(o.type==='BUY')executeBuy(o.symbol,o.qty,{challenge:o,suppressWhatsApp:true});else executeSell(o.symbol,o.qty,{challenge:o,suppressWhatsApp:true});o.status='FILLED';o.filledAt=new Date().toISOString();o.fillPrice=s.price;changed=true}catch(e){o.status='REJECTED';o.reason=e.message;changed=true}}if(changed)S.save()};
 window.stockxSetProtection=function(symbol){const h=S.data.holdings[symbol];if(!h)return;modal(`<h3>Risk controls · ${symbol}</h3><p class="muted">Tetapkan level simulasi. Pemicu diperiksa saat halaman aplikasi diperbarui/dibuka; bukan pemantauan server real-time.</p><div class="field"><label>STOP LOSS PRICE</label><input id="protect-stop" type="number" min="0" step="any" value="${h.stopLoss||''}" placeholder="Kosongkan jika tidak digunakan"></div><div class="field"><label>TAKE PROFIT PRICE</label><input id="protect-take" type="number" min="0" step="any" value="${h.takeProfit||''}" placeholder="Kosongkan jika tidak digunakan"></div><div class="modal-actions"><button class="button secondary" onclick="document.getElementById('modal-root').innerHTML=''">Batal</button><button class="button" onclick="stockxSaveProtection('${symbol}')">Simpan</button></div>`)};
 window.stockxSaveProtection=function(symbol){const h=S.data.holdings[symbol];if(!h)return;const stop=Number($('protect-stop').value),take=Number($('protect-take').value);h.stopLoss=stop>0?stop:null;h.takeProfit=take>0?take:null;S.save();$('modal-root').innerHTML='';renderPage('portfolio');toast('Risk controls tersimpan di browser.')};
 window.stockxCheckProtection=function(){let changed=false;for(const [sym,h] of Object.entries(S.data.holdings)){const s=stock(sym);if(!s||!h.qty)continue;let reason=h.stopLoss&&s.price<=h.stopLoss?'STOP_LOSS':h.takeProfit&&s.price>=h.takeProfit?'TAKE_PROFIT':null;if(reason){try{const tx=executeSell(sym,h.qty);tx.exitReason=reason;h.stopLoss=null;h.takeProfit=null;changed=true;toast(`${reason} ${sym} terpicu dalam simulasi.`)}catch(e){}}}if(changed)S.save()};

 const baseTransactions=window.renderTransactions;
 window.renderTransactions=function(){const base=baseTransactions();const pending=S.data.orders.filter(o=>['PENDING_VERIFICATION','PENDING_LIMIT'].includes(o.status));if(!pending.length)return base;return `<section class="card" style="margin-bottom:16px"><div class="card-title"><h3>Order menunggu verifikasi Cipher</h3><span>${pending.length} pending</span></div>${pending.map(o=>`<div class="card" style="margin:12px 0;padding:14px"><div class="settings-row"><b>${o.type} ${o.symbol} · ${o.qty} saham</b><b class="tag pending">${o.status==='PENDING_VERIFICATION'?'PENDING VERIFICATION':'PENDING LIMIT'}</b></div><p>${escapeHtml(o.clue)}</p><div class="field"><label>CIPHERTEXT</label><div class="cipher-output">${escapeHtml(o.cipher)}</div></div><p class="muted">Algoritma: ${escapeHtml(o.algorithm)} · WhatsApp: ${o.whatsappStatus==='sent'?'Terkirim':o.whatsappStatus==='failed'?'Gagal':'Mengirim'}</p>${o.status==='PENDING_VERIFICATION'?`<div class="field"><label>HASIL DEKRIPSI</label><input id="verify-${o.id}" autocomplete="off" placeholder="Masukkan kalimat hasil dekripsi"></div><button class="button" onclick="stockxVerifyOrder('${o.id}')">Verifikasi & Proses Order</button>`:`<p>Jawaban benar. Menunggu harga limit ${fmt(o.limit,o.market)}.</p>`}<button class="button small secondary" style="margin-left:8px" onclick="stockxResendCipher('${o.id}')">Kirim ulang WhatsApp</button></div>`).join('')}</section>`+base};
 const originalPortfolio=window.renderPortfolio;
 window.renderPortfolio=function(){stockxProcessOrders();stockxCheckProtection();let base=originalPortfolio();const pending=S.data.orders.filter(o=>o.status==='PENDING'),done=S.data.orders.filter(o=>o.status!=='PENDING').slice(-8).reverse();const rows=Object.entries(S.data.holdings).filter(([,h])=>h.qty>0);const total=rows.reduce((a,[sym,h])=>{let s=stock(sym);return a+(s?toAccountCurrency(s.price*h.qty,s.market):0)},0);const allocations=rows.map(([sym,h])=>{let s=stock(sym);return {sym,val:s?toAccountCurrency(s.price*h.qty,s.market):0}}).sort((a,b)=>b.val-a.val);const alloc=allocations.map(x=>`<div class="allocation-row"><span>${x.sym}</span><div class="allocation-track"><i style="width:${total?x.val/total*100:0}%"></i></div><b>${total?(x.val/total*100).toFixed(1):'0.0'}%</b></div>`).join('');return base+`<div class="grid" style="margin-top:16px"><section class="card"><div class="card-title"><h3>Risk controls & allocation</h3><span>Paper portfolio</span></div>${rows.length?rows.map(([sym,h])=>`<div class="settings-row"><span><b>${sym}</b><small class="muted"> SL: ${h.stopLoss?fmt(h.stopLoss,stock(sym).market):'—'} · TP: ${h.takeProfit?fmt(h.takeProfit,stock(sym).market):'—'}</small></span><button class="button small secondary" onclick="stockxSetProtection('${sym}')">Set SL / TP</button></div>`).join(''):'<div class="empty">Tambahkan posisi untuk mengatur Stop Loss dan Take Profit.</div>'}<div class="divider"></div><h4>Asset allocation</h4>${alloc||'<div class="empty">Belum ada alokasi aset.</div>'}</section><section class="card"><div class="card-title"><h3>Pending limit orders</h3><span>${pending.length} active</span></div>${pending.length?pending.map(o=>`<div class="settings-row"><span><b>${o.type} ${o.symbol}</b><small class="muted">${o.qty} saham · limit ${fmt(o.limit,o.market)}</small></span><button class="button small danger" onclick="stockxCancelOrder('${o.id}')">Cancel</button></div>`).join(''):'<div class="empty">Tidak ada limit order tertunda.</div>'}${done.length?`<div class="divider"></div><h4>Order activity</h4>${done.map(o=>`<div class="settings-row"><span>${o.type} ${o.symbol}<small class="muted">${o.reason||o.status}</small></span><b>${o.status}</b></div>`).join('')}`:''}</section></div><div class="card" style="margin-top:16px"><div class="card-title"><h3>Trading journal</h3><span>Catatan pribadi tersimpan lokal</span></div><div class="field"><label>CATATAN / EVALUASI TRADING</label><textarea id="journal-note" rows="3" placeholder="Tulis alasan entry, rencana exit, dan evaluasi..."></textarea></div><button class="button" onclick="stockxAddJournal()">Simpan catatan</button>${(S.data.journal||[]).slice(-5).reverse().map(n=>`<div class="journal-entry"><b>${new Date(n.time).toLocaleString()}</b><p>${escapeHtml(n.text)}</p></div>`).join('')}</div>`};
 window.stockxAddJournal=function(){const text=$('journal-note')?.value.trim();if(!text){toast('Isi catatan terlebih dahulu.',true);return}S.data.journal.push({id:id(),time:new Date().toISOString(),text});S.save();renderPage('portfolio');toast('Catatan trading tersimpan.')};
 function escapeHtml(s){return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))}
 const oldRender=window.renderPage;window.renderPage=function(page){stockxProcessOrders();stockxCheckProtection();if(typeof pages!=='undefined'){if(page==='portfolio')pages.portfolio[1]=window.renderPortfolio;if(page==='transactions')pages.transactions[1]=window.renderTransactions;}return oldRender(page)};
 const oldReset=window.confirmPaperReset;window.confirmPaperReset=function(){oldReset();S.data.orders=[];S.data.journal=[];S.save()};
})();
