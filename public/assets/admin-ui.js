(() => {
  const text=(en,de)=>globalThis.CareAdminI18n?.text(en,de)??en;
  const popup=details=>details.matches('.cms-toolbar details,.save-dropdown,.file-list-options,.file-list-filter,.media-extra-filters,[data-dropdown]')||[...details.children].some(child=>child.tagName!=='SUMMARY'&&['absolute','fixed'].includes(getComputedStyle(child).position));
  const opened=()=>[...document.querySelectorAll('details[open]')].filter(popup);
  document.addEventListener('pointerdown',event=>{for(const menu of opened())if(!menu.contains(event.target))menu.open=false;},true);
  document.addEventListener('keydown',event=>{if(event.key!=='Escape')return;const menus=opened();if(menus.length){menus.at(-1).querySelector('summary')?.focus();menus.forEach(menu=>menu.open=false);event.preventDefault();}},true);
  document.addEventListener('toggle',event=>{if(event.target instanceof HTMLDetailsElement&&event.target.open&&popup(event.target))for(const other of opened())if(other!==event.target&&!other.contains(event.target))other.open=false;},true);

  // Native chooser captions follow the OS language; keep native picking, translate its visible control.
  function enhance(input){
    if(input.dataset.careFileInput)return;input.dataset.careFileInput='true';
    const wrapper=document.createElement('div');wrapper.className='care-file-picker';
    const button=document.createElement('button');button.type='button';button.className='cms-outline-button';button.disabled=input.disabled;
    button.textContent=input.multiple?text('Choose files','Dateien auswählen'):text('Choose file','Datei auswählen');
    const status=document.createElement('span');status.className='care-file-name';status.setAttribute('aria-live','polite');
    input.before(wrapper);wrapper.append(button,status,input);input.tabIndex=-1;
    if(input.id)button.setAttribute('aria-controls',input.id);
    const render=()=>{status.textContent=input.files.length?[...input.files].map(file=>file.name).join(', '):text('No file selected','Keine Datei ausgewählt');};
    button.addEventListener('click',()=>input.click());input.addEventListener('change',render);input.addEventListener('focus',()=>button.focus());
    input.form?.addEventListener('reset',()=>setTimeout(render,0));render();
  }
  const scan=root=>{if(root instanceof Element&&root.matches('input[type=file]'))enhance(root);root.querySelectorAll?.('input[type=file]').forEach(enhance);};
  scan(document);
  new MutationObserver(records=>{for(const record of records)for(const node of record.addedNodes)if(node instanceof Element)scan(node);}).observe(document.body,{childList:true,subtree:true});
})();
