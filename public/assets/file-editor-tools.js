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
  function openMedia({host,token,apply,current,onAlt}) {
    const dialog=document.createElement('dialog');
    dialog.className='media-library editor-media-dialog';dialog.dataset.mediaDialog='';
    dialog.innerHTML=`
      <header><h2 id="editor-media-title">${label('Media library','Mediathek')}</h2><button type="button" class="media-primary" data-close-media aria-label="${label('Close','Schließen')}">&times;</button></header>
      <div class="editor-media-tools">
        <label>${label('Search images','Bilder suchen')} <input type="search" data-media-search></label>
        <div class="editor-media-upload">
          <label for="editor-media-file">${label('Upload from this device (up to 25 MB)','Von diesem Gerät hochladen (bis 25 MB)')}</label>
          <label for="editor-media-file" class="media-primary">${label('Choose image','Bild auswählen')}</label>
          <input id="editor-media-file" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-media-upload aria-label="${label('Choose image','Bild auswählen')}">
          <span data-file-name></span>
        </div>
      </div>
      <dialog class="editor-image-choice" data-upload-actions hidden><strong id="editor-image-choice-title">${label('What would you like to do with this image?','Was möchten Sie mit diesem Bild tun?')}</strong><p data-choice-status role="status"></p></dialog>
      <div data-alt-actions hidden><label>${label('Library alternative text','Alternativtext in der Mediathek')} <input type="text" maxlength="300" data-library-alt></label></div>
      <p data-media-status role="status"></p><div class="media-grid" data-media-options></div>`;
    dialog.setAttribute('aria-labelledby','editor-media-title');
    const get=s=>dialog.querySelector(s), file=get('[data-media-upload]'), name=get('[data-file-name]'), close=get('[data-close-media]'),
      actions=get('[data-upload-actions]'), details=get('[data-alt-actions]'), alt=get('[data-library-alt]'),
      grid=get('[data-media-options]'), search=get('[data-media-search]'), status=get('[data-media-status]');
    actions.setAttribute('aria-labelledby','editor-image-choice-title');
    let images=[],busy=false;
    const resetFile=()=>{file.value='';name.textContent=label('No image chosen','Kein Bild ausgewählt');if(actions.open)actions.close();actions.hidden=true;};
    const say=text=>{status.textContent=text;get('[data-choice-status]').textContent=text;};
    const working=value=>{busy=value;file.disabled=close.disabled=value;grid.inert=actions.inert=details.inert=value;};
    const showAlt=image=>{
      details.hidden=false;alt.value=image.metadata?.alt_text||'';saveAlt.onclick=()=>updateAlt(image);alt.focus();
    };
    function render() {
      const query=search.value.trim().toLocaleLowerCase();
      grid.replaceChildren();
      for(const image of images) {
        const title=image.metadata?.title||image.name;
        if(![title,image.name,image.metadata?.alt_text].some(text=>text?.toLocaleLowerCase().includes(query)))continue;
        const card=document.createElement('div');card.className='media-item';
        const tile=button('',()=>{apply(image);dialog.close();});tile.className='media-tile';tile.dataset.source=image.src;
        if(image.src===current)tile.setAttribute('aria-current','true');
        const visual=document.createElement('div');visual.className='media-thumb';
        const img=document.createElement('img');img.src=image.thumbnail||image.src.split('/').map(encodeURIComponent).join('/');img.alt='';img.loading='lazy';img.decoding='async';
        const caption=document.createElement('strong');caption.className='media-name';caption.textContent=title;
        const edit=button(label('Edit alt text','Alternativtext bearbeiten'),()=>showAlt(image));
        edit.className='editor-media-alt';edit.setAttribute('aria-label',`${edit.textContent}: ${title}`);
        visual.append(img);tile.append(visual,caption);card.append(tile,edit);grid.append(card);
      }
    }
    async function updateAlt(image) {
      working(true);
      try {
        const result=await json('/manage/media/details/',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':token},
          body:JSON.stringify({src:image.src,operation:'alt',alt_text:alt.value})});
        image.metadata=result.data;onAlt?.(image);details.hidden=true;render();
        say(label('Alternative text saved to the library.','Alternativtext in der Mediathek gespeichert.'));
      } catch(error){say(error.message);}
      finally{working(false);}
    }
    async function upload(replace) {
      if(busy||!file.files[0])return;
      const data=new FormData();data.append('file',file.files[0]);data.append('_token',token);
      working(true);say(label('Uploading image…','Bild wird hochgeladen …'));
      try {
        const prepared=window.CareImageUpload?await window.CareImageUpload.prepare(data):data;
        const result=await json('/manage/media/editor-upload/',{method:'POST',body:prepared});
        const image=result.data?.[0];
        if(!image?.src)throw new Error(label('The upload returned no image.','Beim Upload wurde kein Bild zurückgegeben.'));
        images=[image,...images.filter(item=>item.src!==image.src)];
        resetFile();search.value='';render();
        if(replace){apply(image);dialog.close();}
        else say(label('Image saved to the library.','Bild in der Mediathek gespeichert.'));
      } catch(error){say(error.message);}
      finally{working(false);}
    }
    actions.append(button(label('Change image','Bild ändern'),()=>upload(true)),
      button(label('Save to library only','Nur in Mediathek speichern'),()=>upload(false)),
      button(label('Cancel','Abbrechen'),()=>{resetFile();say('');}));
    actions.addEventListener('cancel',event=>{event.preventDefault();if(!busy)resetFile();});
    const saveAlt=button(label('Save alt text','Alternativtext speichern'),()=>{});
    details.append(saveAlt,button(label('Cancel','Abbrechen'),()=>{details.hidden=true;}));
    close.addEventListener('click',()=>dialog.close());
    dialog.addEventListener('cancel',event=>{if(busy)event.preventDefault();});
    dialog.addEventListener('close',()=>dialog.remove(),{once:true});
    file.addEventListener('change',()=>{if(!file.files[0]){resetFile();return;}
      name.textContent=file.files[0].name;actions.hidden=false;actions.showModal();say('');actions.querySelector('button').focus();});
    search.addEventListener('input',render);
    resetFile();host.append(dialog);dialog.showModal();
    say(label('Loading images…','Bilder werden geladen …'));
    file.disabled=true;
    json('/manage/media/files/').then(result=>{
      images=result.data.filter(image=>image.type==='image');render();say('');
    }).catch(error=>say(error.message)).finally(()=>{file.disabled=false;});
    return dialog;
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
