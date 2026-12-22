document.documentElement.classList.add('js');
const toggle = document.querySelector('.nav-toggle');
const menu = document.getElementById('header-links');
function closeMenu(){if(!toggle||!menu)return;toggle.setAttribute('aria-expanded','false');menu.classList.remove('is-open');}
toggle?.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')!=='true';toggle.setAttribute('aria-expanded',String(open));menu.classList.toggle('is-open',open);});
document.addEventListener('click',event=>{if(menu?.classList.contains('is-open')&&!event.target.closest('.header-inner'))closeMenu();});
document.addEventListener('keydown',event=>{if(event.key==='Escape'&&menu?.classList.contains('is-open')){closeMenu();toggle.focus();}});
menu?.addEventListener('click',event=>{if(event.target.closest('a'))closeMenu();});
const dialog = document.getElementById('image-dialog');
let lastImageLink;
document.addEventListener('click',event=>{
 const link=event.target.closest('[data-screenshot]');
 if(!link||!dialog?.showModal||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
 event.preventDefault();lastImageLink=link;
 const img=dialog.querySelector('img');img.src=link.href;img.alt=link.querySelector('img').alt;
 dialog.querySelector('[data-dialog-title]').textContent=img.alt;
 dialog.showModal();
});
dialog?.querySelector('.dialog-close')?.addEventListener('click',()=>dialog.close());
dialog?.addEventListener('click',event=>{if(event.target===dialog){const rect=dialog.getBoundingClientRect();if(event.clientX<rect.left||event.clientX>rect.right||event.clientY<rect.top||event.clientY>rect.bottom)dialog.close();}});
dialog?.addEventListener('close',()=>lastImageLink?.focus({preventScroll:true}));
document.querySelectorAll('[data-copy]').forEach(button=>{
 button.hidden=!navigator.clipboard?.writeText;
 button.addEventListener('click',async()=>{const code=document.getElementById(button.dataset.copy);if(!code)return;try{await navigator.clipboard.writeText(code.textContent);button.textContent='Copied';button.setAttribute('aria-label','Copied to clipboard');}catch{button.textContent='Select text';}setTimeout(()=>{button.textContent='Copy';button.setAttribute('aria-label','Copy example');},2200);});
});
