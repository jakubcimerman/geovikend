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
  const summary=document.querySelector('#summary');
  summary.replaceChildren();
  for(const field of document.querySelectorAll('[data-price]')){
    if(!(field.valueAsNumber>0))continue;
    const line=document.createElement('p');
    const product=field.closest('section').querySelector('.title').textContent.replace(' ↗','');
    const variant=field.closest('details')?' · '+field.getAttribute('aria-label'):'';
    const cost=(field.value*field.dataset.price/100).toLocaleString(lang,{style:'currency',currency:'EUR'});
    line.textContent=field.value+' × '+product+variant+' · '+cost;
    summary.append(line);
  }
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
const gallery=document.querySelector('dialog');
for(const button of document.querySelectorAll('.preview')){
  button.addEventListener('click',()=>{
    const title=button.querySelector('.title').textContent.replace(' ↗','');
    gallery.querySelector('h2').textContent=title;
    const pictures=gallery.querySelector('#pictures');
    pictures.className=button.closest('section').className;
    const photos=JSON.parse(button.dataset.photos);
    pictures.replaceChildren(...photos.map((src,index)=>{
      const img=new Image();
      img.src=src;
      img.alt=title+' '+(index+1);
      return img;
    }));
    if(!photos.length)pictures.append(button.querySelector('.art').cloneNode(true));
    gallery.showModal();
    gallery.scrollTop=0;
  });
}
