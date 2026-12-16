(()=>{
 const form=document.querySelector('[data-site-icon-form]');if(!form)return;
 const text=(en,de)=>globalThis.CareAdminI18n?.text(en,de)??en;
 const file=form.querySelector('#site-icon-file'),canvas=form.querySelector('[data-icon-canvas]'),small=form.querySelector('[data-icon-small]'),zoom=form.querySelector('[data-icon-zoom]'),x=form.querySelector('[data-icon-x]'),y=form.querySelector('[data-icon-y]'),save=form.querySelector('[data-icon-save]'),message=form.querySelector('[data-icon-message]');let image=null,busy=false,selection=0;
 function notice(text,error=false){message.textContent=text;message.dataset.error=String(error);}
 function draw(){if(!image)return;const scale=Math.max(512/image.width,512/image.height)*Number(zoom.value),w=image.width*scale,h=image.height*scale,ctx=canvas.getContext('2d');ctx.clearRect(0,0,512,512);ctx.drawImage(image,-(w-512)*x.value/100,-(h-512)*y.value/100,w,h);const c=small.getContext('2d');c.clearRect(0,0,32,32);c.drawImage(canvas,0,0,32,32);}
 for(const input of [zoom,x,y])input.addEventListener('input',draw);
 form.querySelector('[data-icon-reset]').addEventListener('click',()=>{zoom.value='1';x.value=y.value='50';draw();});
 file.addEventListener('change',async()=>{const current=++selection,chosen=file.files[0];save.disabled=true;if(!chosen)return;
  try{if(chosen.size>25*1024*1024||!['image/png','image/jpeg','image/webp'].includes(chosen.type))throw Error(text('Choose PNG, JPG or WebP up to 25 MB.','Wähle PNG, JPG oder WebP bis 25 MB.'));const next=await createImageBitmap(chosen);if(current!==selection){next.close();return;}image?.close();image=next;zoom.value='1';x.value=y.value='50';form.querySelector('[data-icon-editor]').hidden=false;draw();save.disabled=false;notice(image.width<512||image.height<512?(text('For a sharper icon, use an image at least 512 × 512 pixels.','Für ein schärferes Icon empfehlen wir mindestens 512 × 512 Pixel.')):'');}catch(e){notice(e.message,true);}
 });
 form.addEventListener('submit',async event=>{event.preventDefault();if(busy)return;const action=event.submitter?.value||'save';if(action==='save'&&!image)return;busy=true;save.disabled=true;
  try{const data=new FormData(form);data.set('action',action);if(action==='save'){const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));if(!blob)throw Error(text('Could not crop the image.','Das Bild konnte nicht zugeschnitten werden.'));data.set('icon',blob,'site-icon.png');}
   notice(text('Publishing icon …','Icon wird veröffentlicht …'));const response=await fetch(form.getAttribute('action')||location.pathname,{method:'POST',body:data,headers:{Accept:'application/json'}}),result=await response.json();if(!response.ok)throw Error(result.error||'Could not save.');location.assign('/manage/settings/icon/?status=saved');
  }catch(e){notice(e.message,true);busy=false;save.disabled=!image;}
 });
})();
