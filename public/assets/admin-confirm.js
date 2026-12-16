(() => {
  const text=(en,de)=>globalThis.CareAdminI18n?.text(en,de)??en;
  let queue=Promise.resolve();
  globalThis.CareConfirm=(message,options={})=>{
    const show=()=>new Promise(resolve=>{
      const previous=document.activeElement,dialog=document.createElement('dialog');
      dialog.className='care-confirm';dialog.setAttribute('aria-labelledby','care-confirm-title');dialog.setAttribute('aria-describedby','care-confirm-message');
      const title=document.createElement('h2');title.id='care-confirm-title';title.textContent=text('Confirm action','Aktion bestätigen');
      const body=document.createElement('p');body.id='care-confirm-message';body.textContent=message;
      const actions=document.createElement('div');actions.className='care-confirm-actions';
      const cancel=document.createElement('button');cancel.type='button';cancel.textContent=text('Cancel','Abbrechen');cancel.autofocus=true;
      const accept=document.createElement('button');accept.type='button';accept.dataset.confirmAccept='';accept.textContent=options.confirmLabel||text('Confirm','Bestätigen');
      actions.append(cancel,accept);dialog.append(title,body,actions);document.body.append(dialog);
      let accepted=false;
      cancel.addEventListener('click',()=>dialog.close());
      accept.addEventListener('click',()=>{accepted=true;dialog.close();});
      dialog.addEventListener('click',event=>{const r=dialog.getBoundingClientRect();if(event.target===dialog&&(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom))dialog.close();});
      dialog.addEventListener('close',()=>{dialog.remove();if(previous?.isConnected)previous.focus({preventScroll:true});resolve(accepted);},{once:true});
      dialog.showModal();cancel.focus();
    });
    const result=queue.then(show);queue=result.catch(()=>false);return result;
  };
  const approved=new WeakSet(),pending=new WeakSet();
  document.addEventListener('submit',async event=>{
    const form=event.target;if(!(form instanceof HTMLFormElement))return;
    if(approved.delete(form))return;
    let message=form.dataset.confirm,permanent=false;
    if(form.matches('[data-bulk-form]')){
      const action=document.querySelector('[name="bulk_'+event.submitter?.value+'"]')?.value;
      const selected=document.querySelector('[data-bulk-row]:checked');
      if(action==='trash'&&selected)message=form.dataset.confirmTrash;
      if((action==='purge'||action==='delete')&&selected){permanent=true;message=form.dataset.confirmPurge||text('Permanently delete the selected items? This cannot be undone.','Ausgewählte Einträge endgültig löschen? Das kann nicht rückgängig gemacht werden.');}
    }
    if(!message)return;
    event.preventDefault();event.stopImmediatePropagation();
    if(pending.has(form))return;pending.add(form);const submitter=event.submitter;
    try{
      if(!await globalThis.CareConfirm(message))return;
      if(!form.isConnected)return;
      if(permanent){let input=form.querySelector('input[name=confirmed]');if(!input){input=document.createElement('input');input.type='hidden';input.name='confirmed';form.append(input);}input.value='1';}
      approved.add(form);form.requestSubmit(submitter?.isConnected?submitter:undefined);
    }finally{pending.delete(form);}
  },true);
})();
