(() => {
  const dialog=document.querySelector('[data-care-guide]');if(!dialog)return;
  document.querySelector('[data-care-guide-open]')?.addEventListener('click',()=>dialog.showModal());
  if(dialog.dataset.careGuide==='auto')dialog.showModal();
})();
