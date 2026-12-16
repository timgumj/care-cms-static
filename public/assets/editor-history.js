(() => {
  'use strict';
  const mounted = new WeakSet();
  function mount(host) {
    if (mounted.has(host)) return;
    mounted.add(host);
    const form = host.closest('form'), en = host.dataset.locale.startsWith('en');
    const text = (a,b)=>globalThis.CareAdminI18n?.text(a,b)??(en?a:b);
    const names = ['title','seoTitle','description','content','footerHtml','headerLayout','footerLayout','category'];
    const fields = () => [...form.elements].filter(el => names.some(name => el.name?.endsWith('['+name+']')));
    const capture = () => Object.fromEntries(fields().map(el => [names.find(name => el.name.endsWith('['+name+']')),el.value]));
    const status = document.createElement('p'); status.setAttribute('role','status');
    const restore = document.createElement('button'); restore.type = 'button'; restore.hidden = true;restore.dataset.pmServerDraft='';
    restore.textContent = text('Restore server draft','Server-Entwurf wiederherstellen');
    const discard = document.createElement('button'); discard.type='button'; discard.hidden=true;
    discard.textContent=text('Discard server draft','Server-Entwurf verwerfen');
    const select = document.createElement('select'); select.setAttribute('aria-label',text('Saved revisions','Gespeicherte Versionen'));
    const option = document.createElement('option'); option.value=''; option.textContent=text('Saved revisions…','Gespeicherte Versionen…'); select.append(option);
    const load = document.createElement('button'); load.type='button'; load.disabled=true;
    load.textContent=text('Load revision into editor','Version im Editor laden');
    select.addEventListener('change',()=>load.disabled=!select.value);
    host.className='pm-server-history'; host.append(status,restore,discard,select,load);
    let draft=null,timer=null,writing=false,stopped=false,submitted=false,dirty=false;
    let last=JSON.stringify(capture());
    const apply = async data => {
      if (!await globalThis.CareConfirm(text('Replace the current editor contents with this copy? It will not be published until you save.','Aktuellen Editor-Inhalt ersetzen? Erst mit Speichern wird diese Kopie übernommen.'))) return false;
      for (const el of fields()) {
        const key=names.find(name=>el.name.endsWith('['+name+']'));
        if (typeof data[key]!=='string') continue;
        el.value=data[key]; el.dispatchEvent(new Event('input',{bubbles:true}));
      }
      status.textContent=text('Copy loaded. Review your changes and use Save.','Kopie geladen. Änderungen prüfen und speichern.');
      return true;
    };
    const request = async (url,options={}) => {
      const response=await fetch(url,{credentials:'same-origin',...options,headers:{'Accept':'application/json','X-CSRF-Token':host.dataset.token,...options.headers}});
      if (!response.ok || !(response.headers.get('content-type')||'').includes('application/json')) {
        if(response.status===409) { stopped=true; throw new Error('conflict'); }
        throw new Error('unavailable');
      }
      return response.json();
    };
    request(host.dataset.url).then(data=>{
      draft=data.draft;
      if(draft){restore.hidden=discard.hidden=false; status.textContent=draft.version!==Number(host.dataset.version)?text('A server draft from an older page version is available. Review carefully before saving.','Ein Server-Entwurf einer älteren Seitenversion ist verfügbar. Vor dem Speichern sorgfältig prüfen.'):text('A private server draft is available. Restore or discard it before autosave resumes.','Ein privater Server-Entwurf ist verfügbar. Wiederherstellen oder verwerfen, bevor automatisch gespeichert wird.');}
      for(const revision of data.revisions){const item=document.createElement('option'); item.value=String(revision.id); item.textContent=new Date(revision.saved_at*1000).toLocaleString(en?'en-GB':'de-AT')+' · v'+revision.base_version; select.append(item);}
    }).catch(()=>status.textContent=text('Server recovery unavailable. Browser recovery remains active.','Server-Wiederherstellung nicht verfügbar. Browser-Kopie bleibt aktiv.'));
    restore.addEventListener('click',async()=>{if(draft&&await apply(draft.data)){draft=null;restore.hidden=discard.hidden=true;}});
    discard.addEventListener('click',async()=>{
      try{await request(host.dataset.url,{method:'DELETE'});draft=null;restore.hidden=discard.hidden=true;status.textContent=text('Server draft discarded.','Server-Entwurf verworfen.');}
      catch{status.textContent=text('Could not discard the draft.','Entwurf konnte nicht verworfen werden.');}
    });
    load.addEventListener('click',async()=>{
      if(!select.value)return;
      try{const result=await request(host.dataset.url+'?revision='+encodeURIComponent(select.value));await apply(result.data);}
      catch{status.textContent=text('Could not load this revision.','Version konnte nicht geladen werden.');}
    });
    async function save() {
      if(stopped||submitted||writing||!dirty||draft)return;
      writing=true;
      const data=capture(),encoded=JSON.stringify(data);
      try{
        if(encoded!==last){await request(host.dataset.url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({version:Number(host.dataset.version),data})});last=encoded;status.textContent=text('Private server draft saved. The website is unchanged until you Save.','Privater Server-Entwurf gespeichert. Website erst mit Speichern aktualisiert.');}
      }catch(error){status.textContent=error.message==='conflict'?text('Another session saved this page. Reload and review your browser recovery copy.','Seite in anderer Sitzung gespeichert. Neu laden und Browser-Kopie prüfen.'):text('Server draft could not be saved. Save manually; browser recovery remains active.','Server-Entwurf nicht gespeichert. Bitte manuell speichern; Browser-Kopie bleibt aktiv.');}
      finally{writing=false;}
    }
    const change=()=>{dirty=true;clearTimeout(timer);timer=setTimeout(save,5000);};
    form.addEventListener('input',change);form.addEventListener('change',change);
    form.addEventListener('submit',()=>{if(!form.hasAttribute('data-file-editor-save')){submitted=true;clearTimeout(timer);}});
    form.addEventListener('care:file-saved',({detail})=>{
      host.dataset.version=detail.version;draft=null;stopped=false;restore.hidden=discard.hidden=true;
      if(detail.clean){clearTimeout(timer);dirty=false;last=JSON.stringify(capture());status.textContent='';}
      else change();
    });
    window.addEventListener('pagehide',()=>clearTimeout(timer));
  }
  function init(){document.querySelectorAll('[data-care-history]').forEach(mount);}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
  document.addEventListener('turbo:load',init);
})();
