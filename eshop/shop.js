const lang=document.documentElement.lang;
try {
  const preferred=localStorage.getItem('geovikend-lang');
  if(!location.search && preferred && [...document.links].some(a=>a.search==='?lang='+preferred))
    location.replace('?lang='+preferred);
  else localStorage.setItem('geovikend-lang',lang);
} catch {}
const checkout=document.querySelector('#checkout');
const picker=document.querySelector('.picker');
const cut=document.querySelector('#cut');
const size=document.querySelector('#size');
const variants=[...document.querySelectorAll('[data-variant]')];
const quantities=[...document.querySelectorAll('[data-price]')];
const cartKey='geovikend-cart:'+location.pathname.replace(/index[.]php$/,'');
const chips=new Map();

function showVariant(){
  for(const row of variants){
    row.hidden=row.dataset.variant!==cut.value+'-'+size.value;
    chips.get(row).setAttribute('aria-pressed',String(!row.hidden));
  }
}
if(picker){
  for(const row of variants){
    const chip=document.createElement('button');
    chip.type='button';
    chip.addEventListener('click',()=>{
      [cut.value,size.value]=row.dataset.variant.split('-');
      showVariant();
      row.querySelector('input').focus();
    });
    chips.set(row,chip);
    document.querySelector('#chosen').append(chip);
  }
  picker.hidden=false;
  picker.addEventListener('change',showVariant);
}
function restoreCart(){
  if(!checkout)return;
  try{
    const saved=JSON.parse(sessionStorage.getItem(cartKey));
    if(saved?.key===checkout.elements.key.value){
      for(const field of quantities){
        if(field.name in saved.qty)field.value=saved.qty[field.name];
      }
    }
  }catch{}
  const first=variants.find(row=>row.querySelector('input').valueAsNumber>0);
  if(first)[cut.value,size.value]=first.dataset.variant.split('-');
  showVariant();
}
const limited=quantities.filter(input=>input.dataset.sku);
const pools=Object.fromEntries(limited.map(input=>[input.dataset.sku,Number(input.dataset.pool)]));
const components=sku=>sku==='pair'?['silver','copper']:[sku];

function updateLimits(edited){
  const messages=checkout.querySelector('.grid').dataset;
  const left={...pools};
  // Keep existing choices when editing. For a stale cart, keep singles first.
  const ordered=limited.filter(input=>input!==edited);
  if(edited?.dataset.sku)ordered.push(edited);
  for(const field of ordered){
    const sku=field.dataset.sku;
    const pool=components(sku);
    const available=Math.min(...pool.map(key=>left[key]??pools[sku]));
    if(field.valueAsNumber>Math.min(5,available))field.value=Math.min(5,available);
    for(const key of pool){
      left[key]=(left[key]??pools[sku])-Math.max(0,field.valueAsNumber||0);
    }
  }
  for(const field of limited){
    const sku=field.dataset.sku;
    const qty=Math.max(0,field.valueAsNumber||0);
    const max=Math.min(5,...components(sku).map(key=>left[key]+qty));
    field.max=max;
    field.parentElement.querySelector('[data-step="1"]').disabled=qty>=max;
    const hint=document.getElementById('limit-'+sku);
    const shared=max<Math.min(5,pools[sku]);
    hint.textContent=shared?messages.shared.replace('%d',max):messages.limit;
    hint.hidden=!shared && qty<5;
  }
}
function total(edited){
  const output=document.querySelector('output');
  if(!output)return;
  updateLimits(edited);
  for(const [row,chip] of chips){
    const input=row.querySelector('input');
    chip.hidden=!(input.valueAsNumber>0);
    chip.textContent=input.getAttribute('aria-label')+' × '+input.value;
  }
  try{
    const qty=Object.fromEntries(quantities.map(field=>[field.name,field.value]));
    sessionStorage.setItem(cartKey,JSON.stringify({key:checkout.elements.key.value,qty}));
  }catch{}
  const summary=document.querySelector('#summary');
  summary.replaceChildren();
  for(const field of document.querySelectorAll('[data-price]')){
    if(!(field.valueAsNumber>0))continue;
    const line=document.createElement('p');
    const product=field.closest('section').querySelector('.title').textContent.replace(' ↗','');
    const variant=field.closest('[data-variant]')?' · '+field.getAttribute('aria-label'):'';
    const cost=(field.value*field.dataset.price/100).toLocaleString(lang,{style:'currency',currency:'EUR'});
    line.textContent=field.value+' × '+product+variant+' · '+cost;
    summary.append(line);
  }
  const cents=[...document.querySelectorAll('[data-price]')].reduce((sum,i)=>sum+i.value*i.dataset.price,0);
  output.value=(cents/100).toLocaleString(lang,{style:'currency',currency:'EUR'});
}
for(const input of quantities){
  input.addEventListener('input',()=>total(input));
  for(const button of input.parentElement.querySelectorAll('[data-step]')){
    button.addEventListener('click',()=>{
      if(button.dataset.step==='1')input.stepUp();
      else input.stepDown();
      total(input);
    });
  }
}
restoreCart();
total();
window.addEventListener('pageshow',()=>total());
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
    const description=button.closest("section").querySelector(".product-description");
    pictures.append(description.content.cloneNode(true));
    gallery.showModal();
    gallery.scrollTop=0;
  });
}
