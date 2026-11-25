/* Runtime for pre-rendered theme packages. Node and a database are not required. */
(()=>{
 const config=JSON.parse(document.querySelector('#care-site-config')?.textContent||'{}');
 window.whDesign=config.design;window.wombHeartSettings={checkoutUrl:''};
 (async()=>{for(const src of config.scripts||[]){if(!/^\/theme\/js\/[a-z0-9_./-]+\.js(?:\?v=[a-f0-9]{16})?$/i.test(src))continue;
  await new Promise(resolve=>{const script=document.createElement('script');script.src=src;if(src.split('?')[0].endsWith('/wordpress.js')||src.includes('/page-'))script.type='module';script.onload=script.onerror=resolve;document.body.append(script);});
 }})();
 if(!config.preview)return;
 const send=data=>parent.postMessage(data,config.origin);
 document.addEventListener('click',event=>{
  document.querySelector('[data-care-selected]')?.removeAttribute('data-care-selected');
  const slider=event.target.closest('.hero-slider');if(slider){event.preventDefault();event.stopImmediatePropagation();send({type:'care:slider',index:[...document.querySelectorAll('.hero-slider')].indexOf(slider)});return;}
  const el=event.target.closest('[data-care-field]')||document.elementsFromPoint(event.clientX,event.clientY).find(e=>e.matches('img[data-care-field]'));
  if(!el){send({type:'care:deselect'});if(event.target.closest('a'))event.preventDefault();return;}
  if(!event.target.closest('.nidra-toggle-summary'))event.preventDefault();event.stopImmediatePropagation();document.querySelector('[data-care-selected]')?.removeAttribute('data-care-selected');el.setAttribute('data-care-selected','');
  send({type:'care:select',id:el.dataset.careField,alt:el.dataset.careAlt||'',link:el.dataset.careLink||el.closest('a[data-care-link]')?.dataset.careLink||''});
 },true);
 const filters={grayscale:'grayscale(1)',sepia:'sepia(1)',contrast:'contrast(1.2)'};
 window.addEventListener('message',event=>{
  if(event.source!==parent||event.origin!==config.origin||event.data?.type!=='care:fields')return;
  if(Array.isArray(event.data.hiddenSections)){
   const removed=new Set(event.data.hiddenSections);
   document.querySelectorAll('[data-care-section]').forEach(el=>{el.hidden=removed.has(el.dataset.careSection);});
   window.dispatchEvent(new Event('care:sections-change'));
  }
  for(const[id,value]of Object.entries(event.data.fields||{})){
   const field=config.schema[id];if(!field||typeof value!=='string')continue;
   for(const el of document.querySelectorAll(`[data-care-field="${CSS.escape(id)}"]`)){
    if(field.type==='image')el.setAttribute('src',value);
    else if(field.type==='richtext')el.innerHTML=value;
    else if(field.type==='text')el.textContent=value;
   }
   for(const el of document.querySelectorAll(`[data-care-alt="${CSS.escape(id)}"]`))el.setAttribute('alt',value);
   for(const el of document.querySelectorAll(`[data-care-link="${CSS.escape(id)}"]`))el.setAttribute('href',value);
  }
  for(const[id,s]of Object.entries(event.data.imageSettings||{})){
   const el=document.querySelector(`img[data-care-field="${CSS.escape(id)}"]`);if(!el)continue;
   // Match the Svelte image presentation contract.
   const original=el.dataset.careBaseStyle??el.dataset.careOriginalStyle??el.getAttribute('style')??'';el.dataset.careOriginalStyle=original;el.setAttribute('style',original);
   if(s.width&&s.width!=='auto'){el.style.width='100%';el.style.maxWidth=s.width+'px';el.style.height='auto';}
   if(s.ratio&&s.ratio!=='auto'){el.style.aspectRatio=s.ratio.replace(':',' / ');el.style.objectFit='cover';}
   if(s.focusX!==undefined)el.style.objectPosition=`${s.focusX}% ${s.focusY}%`;
   if(filters[s.filter])el.style.filter=filters[s.filter];
   if(s.align&&s.align!=='theme'){el.style.display='block';el.style.marginLeft=s.align==='left'?'0':'auto';el.style.marginRight=s.align==='right'?'0':'auto';}
  }
  document.querySelectorAll('[data-care-repeat-field]').forEach(el=>{el.hidden=Number(el.dataset.careRepeatIndex)>=Number(event.data.fields[el.dataset.careRepeatField]||0);});
  window.dispatchEvent(new Event('care:repeat-change'));
  window.dispatchEvent(new Event('resize'));
 });
 send({type:'care:ready'});
})();
