(() => {
const KEY='stockx_demo_v2';
const DEFAULT_PAPER_CASH=100000000;
const initial=()=>({
  user:{name:'Guest Trader',cash:DEFAULT_PAPER_CASH,whatsapp:'',whatsappConsent:false},
  paper:{mode:'PAPER',initialCash:DEFAULT_PAPER_CASH,createdAt:new Date().toISOString()},
  holdings:{},watchlist:['BBCA','NVDA','TLKM'],transactions:[],settings:{theme:'dark',lang:'id'}
});
window.Store={
 load(){
  try{
   const old=JSON.parse(localStorage.getItem(KEY)) || JSON.parse(localStorage.getItem('stockx_demo_v1'));
   if(!old)return initial();
   const base=initial();
   const merged={...base,...old,user:{...base.user,...(old.user||{})},paper:{...base.paper,...(old.paper||{})},settings:{...base.settings,...(old.settings||{})}};
   // Migrate existing demo accounts without changing their current cash/positions.
   if(!old.paper)merged.paper={mode:'PAPER',initialCash:DEFAULT_PAPER_CASH,createdAt:new Date().toISOString()};
   localStorage.setItem(KEY,JSON.stringify(merged));
   return merged;
  }catch{return initial()}
 },
 save(){localStorage.setItem(KEY,JSON.stringify(this.data))},
 reset(initialCash=DEFAULT_PAPER_CASH){
  const fresh=initial();fresh.user.cash=Number(initialCash);fresh.paper.initialCash=Number(initialCash);fresh.paper.createdAt=new Date().toISOString();this.data=fresh;this.save();
 },
 data:null
};
Store.data=Store.load();
})();
