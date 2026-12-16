(() => {
 'use strict';
 const form=document.querySelector('[data-certifications]');if(!form)return;
 const en=form.dataset.locale.startsWith('en'),text=(a,b)=>globalThis.CareAdminI18n?.text(a,b)??(en?a:b);
 const host=form.querySelector('[data-certificate-rows]'),status=form.querySelector('[data-certificate-status]'),add=form.querySelector('[data-certificate-add]'),upload=form.querySelector('[data-certificate-upload]');
 let items=[],images=[];try{items=JSON.parse(form.elements.items.value);}catch{}
 function sync(){form.elements.items.value=JSON.stringify(items.map(({src,alt,url})=>({src,alt,url})));}
 function icon(name){const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');svg.setAttribute('width','18');svg.setAttribute('height','18');svg.setAttribute('aria-hidden','true');const use=document.createElementNS(svg.namespaceURI,'use');use.setAttribute('href','/assets/admin-icons.svg?v=5#'+name);svg.append(use);return svg;}
 function action(label,name,fn){const button=document.createElement('button');button.type='button';button.title=label;button.setAttribute('aria-label',label);button.append(icon(name));button.addEventListener('click',fn);return button;}
 function render(){
  host.replaceChildren();add.disabled=items.length>=24;
  items.forEach((item,index)=>{
   const row=document.createElement('fieldset');row.className='cms-certificate-row';
   const legend=document.createElement('legend');legend.textContent=text('Certificate ','Zertifikat ')+(index+1);row.append(legend);
   const preview=document.createElement('img');preview.alt='';preview.width=100;preview.height=70;if(item.src)preview.src=item.src;row.append(preview);
   const controls=document.createElement('div');controls.className='cms-certificate-fields';
   const imageLabel=document.createElement('label');imageLabel.textContent=text('Image from library','Bild aus der Mediathek');const select=document.createElement('select');select.required=true;const empty=document.createElement('option');empty.value='';empty.textContent=text('Choose an image','Bild auswählen');select.append(empty);
   images.forEach(image=>{const option=document.createElement('option');option.value=image.src;option.textContent=image.name+' · '+image.width+' × '+image.height;select.append(option);});select.value=item.src;imageLabel.append(select);controls.append(imageLabel);
   const altLabel=document.createElement('label');altLabel.textContent=text('Certificate name / alternative text','Zertifikatsname / Alternativtext');const alt=document.createElement('input');alt.value=item.alt;alt.maxLength=200;alt.required=true;altLabel.append(alt);controls.append(altLabel);
   const linkLabel=document.createElement('label');linkLabel.textContent=text('Optional HTTPS link','Optionaler HTTPS-Link');const link=document.createElement('input');link.type='url';link.value=item.url;link.maxLength=2048;link.placeholder='https://';linkLabel.append(link);controls.append(linkLabel);
   select.addEventListener('change',()=>{item.src=select.value;if(item.src)preview.src=item.src;else preview.removeAttribute('src');if(!item.alt){item.alt=images.find(image=>image.src===item.src)?.name||'';alt.value=item.alt;}sync();});alt.addEventListener('input',()=>{item.alt=alt.value;sync();});link.addEventListener('input',()=>{item.url=link.value;sync();});
   const actions=document.createElement('div');actions.className='cms-certificate-actions';const up=action(text('Move up','Nach oben'),'arrow-up',()=>{[items[index-1],items[index]]=[items[index],items[index-1]];sync();render();});up.disabled=index===0;const down=action(text('Move down','Nach unten'),'arrow-down',()=>{[items[index+1],items[index]]=[items[index],items[index+1]];sync();render();});down.disabled=index===items.length-1;actions.append(up,down,action(text('Remove certificate','Zertifikat entfernen'),'delete',()=>{items.splice(index,1);sync();render();}));row.append(controls,actions);host.append(row);
  });
  if(!items.length){const message=document.createElement('p');message.textContent=text('No certificates added. The website section is hidden.','Keine Zertifikate hinzugefügt. Der Bereich auf der Website bleibt ausgeblendet.');host.append(message);}sync();
 }
 async function load(){const response=await fetch(form.dataset.mediaUrl,{credentials:'same-origin',headers:{Accept:'application/json'}});if(!response.ok)throw new Error();const data=await response.json();images=data.data;render();}
 add.addEventListener('click',()=>{if(items.length>=24)return;items.push({src:'',alt:'',url:''});render();host.lastElementChild.querySelector('select')?.focus();});
 upload.addEventListener('change',async()=>{
  if(!upload.files.length)return;const submit=form.querySelector('[type="submit"]');submit.disabled=true;upload.disabled=true;status.textContent=text('Uploading…','Wird hochgeladen…');
  try{const body=new FormData();for(const file of upload.files)body.append('files[]',file);const response=await fetch(form.dataset.uploadUrl,{method:'POST',credentials:'same-origin',headers:{'X-CSRF-Token':form.dataset.uploadToken,Accept:'application/json'},body});const data=await response.json();if(!response.ok)throw new Error(data.error||text('Upload failed.','Upload fehlgeschlagen.'));await load();status.textContent=text('Uploaded. Choose the images in your certificate rows, then save.','Hochgeladen. Bilder in den Zertifikatszeilen auswählen und speichern.');upload.value='';}catch(error){status.textContent=error.message||text('Upload unavailable. Reload and try again.','Upload nicht verfügbar. Neu laden und erneut versuchen.');}finally{submit.disabled=false;upload.disabled=false;}
 });
 form.addEventListener('submit',sync);load().catch(()=>{status.textContent=text('Could not load the media library. Reload before editing the list.','Mediathek nicht verfügbar. Vor der Listenbearbeitung neu laden.');add.disabled=true;});
})();
