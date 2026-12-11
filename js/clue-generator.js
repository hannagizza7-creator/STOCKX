window.Clue={
 buy(){const words=['Market','Aktif','Bergerak','Naik','Saat','Investor','Memantau','Saham','Dengan','Cermat','Peluang','Terbuka'];return words.sort(()=>Math.random()-.5).slice(0,7).join(' ') + '.'},
 sell(){const words=['investor','membaca','peluang','pasar','dengan','strategi','yang','terukur','setiap','hari'];return words.sort(()=>Math.random()-.5).slice(0,8).map((w,i)=>i===Math.floor(Math.random()*8)?w.toUpperCase():w).join(' ')+'.'},
 extractInitials(s){return s.split(/\s+/).map(w=>(w.match(/[A-Z]/g)||[]).join('')).join('')}
};