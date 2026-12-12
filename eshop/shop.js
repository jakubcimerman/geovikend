const lang=document.documentElement.lang;
try {
  const preferred=localStorage.getItem('geovikend-lang');
  if(!location.search && preferred && [...document.links].some(a=>a.search==='?lang='+preferred))
    location.replace('?lang='+preferred);
  else localStorage.setItem('geovikend-lang',lang);
} catch {}
function total(){
  const output=document.querySelector('output');
  if(!output)return;
  const cents=[...document.querySelectorAll('[data-price]')].reduce((sum,i)=>sum+i.value*i.dataset.price,0);
  output.value=(cents/100).toLocaleString(lang,{style:'currency',currency:'EUR'});
}
document.addEventListener('click',e=>{
  if(!e.target.dataset.step)return;
  const i=e.target.parentElement.querySelector('input');
  i.stepUp(Number(e.target.dataset.step));
  total();
});
document.addEventListener('input',total);
window.addEventListener('pageshow',total);
