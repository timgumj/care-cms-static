(() => {
  const dialog=document.getElementById('practice-announcement-dialog');if(!dialog)return;
  document.querySelector('[data-announcement-open]')?.addEventListener('click',()=>dialog.showModal());
  dialog.addEventListener('click',event=>{if(event.target!==dialog)return;const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();});
  const key=dialog.dataset.careAutoOpen;
  if(key){const storageKey='care-announcement:'+document.documentElement.lang+':'+key;let seen=false;try{seen=sessionStorage.getItem(storageKey)==='1';}catch{}if(!seen){dialog.showModal();try{sessionStorage.setItem(storageKey,'1');}catch{}}}
})();
