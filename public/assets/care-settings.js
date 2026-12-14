(() => {
  const form=document.querySelector('[data-care-option-tabs]');
  if(!form)return;
  const nav=form.querySelector('.care-options-tabs, .care-admin-tabs'),tabs=[...form.querySelectorAll('[data-option-tab]')],panels=[...form.querySelectorAll('[data-option-panel]')];
  const first=tabs[0].dataset.optionTab,storageKey=form.dataset.careOptionTabs==='design'?'care-design-panel':'care-options-panel';
  nav.setAttribute('role','tablist');
  function activate(key,focus=false){
    if(!tabs.some(tab=>tab.dataset.optionTab===key))key=first;
    for(const tab of tabs){const active=tab.dataset.optionTab===key;tab.setAttribute('role','tab');tab.setAttribute('aria-selected',String(active));tab.tabIndex=active?0:-1;if(active&&focus)tab.focus();}
    for(const panel of panels){panel.setAttribute('role','tabpanel');panel.hidden=panel.dataset.optionPanel!==key;}
    try{sessionStorage.setItem(storageKey,key);}catch{}
  }
  for(const tab of tabs){
    tab.addEventListener('click',()=>activate(tab.dataset.optionTab));
    tab.addEventListener('keydown',event=>{
      const index=tabs.indexOf(tab);let next;
      if(event.key==='ArrowRight')next=(index+1)%tabs.length;
      else if(event.key==='ArrowLeft')next=(index+tabs.length-1)%tabs.length;
      else if(event.key==='Home')next=0;else if(event.key==='End')next=tabs.length-1;else return;
      event.preventDefault();activate(tabs[next].dataset.optionTab,true);
    });
  }
  let initial=first;try{initial=sessionStorage.getItem(storageKey)||initial;}catch{}
  const invalid=form.querySelector('[aria-invalid=true]');if(invalid)initial=invalid.closest('[data-option-panel]')?.dataset.optionPanel||initial;
  activate(initial);
  for(const row of form.querySelectorAll('.care-option-social')){
    const enabled=row.querySelector('[type=checkbox]'),url=row.querySelector('[type=url]');
    const sync=()=>url.required=enabled.checked;enabled.addEventListener('change',sync);sync();
  }
  // Reveal the field before the browser tries to focus a validation error in another tab.
  form.addEventListener('invalid',event=>{
    const panel=event.target.closest('[data-option-panel]');
    if(panel)activate(panel.dataset.optionPanel);
    const details=event.target.closest('details');if(details)details.open=true;
  },true);
  for(const editor of form.querySelectorAll('.care-code-editor')){
    const area=editor.querySelector('textarea'),numbers=editor.querySelector('[data-code-lines]'),expand=editor.querySelector('[data-code-expand]');
    const sync=()=>{numbers.textContent=Array.from({length:area.value.split('\n').length},(_,i)=>i+1).join('\n');numbers.scrollTop=area.scrollTop;};
    area.addEventListener('input',sync);area.addEventListener('scroll',()=>numbers.scrollTop=area.scrollTop);
    area.addEventListener('keydown',event=>{if(event.key!=='Tab'||event.shiftKey)return;event.preventDefault();area.setRangeText('  ',area.selectionStart,area.selectionEnd,'end');area.dispatchEvent(new Event('input',{bubbles:true}));});
    expand.addEventListener('click',()=>{const open=editor.classList.toggle('is-expanded');expand.setAttribute('aria-expanded',String(open));sync();});sync();
  }
  let dirty=false;form.addEventListener('input',()=>dirty=true);form.addEventListener('change',()=>dirty=true);form.addEventListener('submit',()=>dirty=false);
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
})();
