(() => {
  const english = document.documentElement.lang !== 'de';
  const label = (en,de) => english ? en : de;
  const button = (text,action) => {
    const node=document.createElement('button');node.type='button';node.textContent=text;
    node.addEventListener('click',action);return node;
  };
  async function json(url, options={}) {
    const response=await fetch(url,{...options,credentials:'same-origin',headers:{Accept:'application/json',...options.headers}});
    if (!response.headers.get('Content-Type')?.includes('application/json')) {
      throw new Error(label('Unexpected server response. If your session expired, sign in again before retrying.','Unerwartete Serverantwort. Bei abgelaufener Sitzung erneut anmelden und nochmals versuchen.'));
    }
    const result=await response.json();
    if(!response.ok)throw new Error(result.error||label('The request failed.','Die Anfrage ist fehlgeschlagen.'));
    return result;
  }
  function openMedia({host,apply,onAlt}) {
    const dialog=document.createElement('dialog'), frame=document.createElement('iframe'), header=document.createElement('header'), title=document.createElement('h2');
    const opener=document.activeElement;
    dialog.className='media-library editor-media-dialog editor-full-library';dialog.dataset.mediaDialog='';
    title.id='editor-library-title';title.textContent=label('Media library','Mediathek');dialog.setAttribute('aria-labelledby',title.id);
    const close=button('×',()=>dialog.close());close.dataset.closeMedia='';close.setAttribute('aria-label',label('Close','Schließen'));
    header.append(title,close);frame.title=label('Choose or manage images','Bilder auswählen oder verwalten');frame.src='/manage/library/?picker=1';
    dialog.append(header,frame);host.append(dialog);
    let pending=false;
    async function receive(event){
      if(event.origin!==location.origin||event.source!==frame.contentWindow||event.data?.type!=='care:media-select'||pending)return;
      const source=event.data?.source;if(typeof source!=='string')return;
      pending=true;close.disabled=true;
      try{
        const result=await json('/manage/media/files/');
        const image=result.data.find(item=>item.type==='image'&&item.src===source);
        if(!image)throw new Error(label('This image is no longer available.','Dieses Bild ist nicht mehr verfügbar.'));
        apply(image);onAlt?.(image.metadata?.alt_text||'');dialog.close();
      }catch(error){title.textContent=error.message;}finally{pending=false;close.disabled=false;}
    }
    window.addEventListener('message',receive);
    dialog.addEventListener('cancel',event=>{if(pending)event.preventDefault();});
    dialog.addEventListener('close',()=>{window.removeEventListener('message',receive);dialog.remove();opener?.focus({preventScroll:true});},{once:true});
    dialog.showModal();return dialog;
  }
  function save(form,{before,onSaved,busyMessage,message}) {
    const toast=document.createElement('div');toast.className='editor-save-toast';toast.dataset.saveStatus='';
    toast.setAttribute('role','status');toast.hidden=true;form.append(toast);
    let pending=false,timer;
    const show=(text,error=false)=>{
      clearTimeout(timer);toast.textContent=text;toast.hidden=false;toast.classList.toggle('is-error',error);
      if(!error)timer=setTimeout(()=>{toast.hidden=true;},4500);
    };
    form.addEventListener('submit',async event=>{
      if(event.defaultPrevented)return;
      event.preventDefault();
      if(pending)return;
      const version=form.elements.namedItem('version');
      try {
        const state=before?.();
        if(state===false){show(busyMessage,true);return;}
        pending=true;
        const data=event.submitter?new FormData(form,event.submitter):new FormData(form);
        const result=await json(form.action,{method:'POST',body:data,redirect:'error'});
        if(!Number.isInteger(result.version)||!['saved','published'].includes(result.status))throw new Error(label('Could not confirm the save.','Speichern konnte nicht bestätigt werden.'));
        version.value=result.version;onSaved?.(result,state);
        show(message(result.status));
      }catch(error){show(error.message,true);}
      finally{pending=false;}
    });
  }
  function applyLink(root,range,url,newTab) {
    const doc=root.ownerDocument,selection=doc.getSelection();
    if(!range||range.collapsed||!root.contains(range.commonAncestorContainer))return false;
    root.focus();selection.removeAllRanges();selection.addRange(range);
    const ids=new Map([...root.querySelectorAll('a')].map(a=>[a,a.getAttribute('href')]));
    if(!doc.execCommand('createLink',false,url))return false;
    for(const a of root.querySelectorAll('a')) {
      if(a.getAttribute('href')!==url||!(range.intersectsNode(a)||!ids.has(a)||ids.get(a)!==url))continue;
      if(newTab){a.target='_blank';a.rel='noopener noreferrer';}
      else {a.removeAttribute('target');a.removeAttribute('rel');}
    }
    return true;
  }
  const validLink=url=>/^(?:https?:\/\/|mailto:|tel:|\/(?!\/)|#)/i.test(url)&&!/[\x00-\x20<>"\x7f]/.test(url);
  function openLink(host,root,onChange) {
    const selection=root.ownerDocument.getSelection();
    if(!selection?.rangeCount||selection.isCollapsed||!root.contains(selection.anchorNode)||!root.contains(selection.focusNode))return;
    const range=selection.getRangeAt(0).cloneRange();
    const anchor=(selection.anchorNode.parentElement?.closest('a')||null),dialog=document.createElement('dialog');
    dialog.className='editor-link-dialog';
    dialog.innerHTML=`<h2>${label('Edit link','Link bearbeiten')}</h2>
      <label>${label('Link destination','Linkziel')} <input type="text" maxlength="2048" placeholder="https://"></label>
      <label>${label('Open in','Öffnen in')} <select><option value="">${label('Same tab','Gleicher Tab')}</option><option value="_blank">${label('New tab','Neuer Tab')}</option></select></label>`;
    const input=dialog.querySelector('input'),target=dialog.querySelector('select');
    input.value=anchor?.getAttribute('href')||'';target.value=anchor?.target==='_blank'?'_blank':'';
    input.addEventListener('input',()=>input.setCustomValidity(''));
    const submit=()=>{
      const url=input.value.trim();
      if(!validLink(url)){input.setCustomValidity(label('Enter a valid link.','Gültigen Link eingeben.'));input.reportValidity();return;}
      dialog.close();
      if(applyLink(root,range,url,target.value==='_blank'))onChange();
    };
    dialog.append(button(label('Apply link','Link anwenden'),submit),button(label('Cancel','Abbrechen'),()=>dialog.close()));
    dialog.addEventListener('keydown',event=>{if(event.key==='Enter'&&event.target===input){event.preventDefault();submit();}});
    dialog.addEventListener('close',()=>dialog.remove(),{once:true});
    host.append(dialog);dialog.showModal();input.focus();
  }
  window.CareFileEditor={openMedia,save,applyLink,validLink,openLink};
})();
