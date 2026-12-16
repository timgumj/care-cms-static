(() => {
  'use strict';
  function init() {
    const field=document.querySelector('[data-pm-editor]'),form=field?.closest('form');
    if(!form||form.dataset.feedbackMounted)return;
    form.dataset.feedbackMounted='true';
    const en=(field.dataset.uiLocale||document.documentElement.lang).startsWith('en');
    const text=(a,b)=>globalThis.CareAdminI18n?.text(a,b)??(en?a:b);
    const bar=document.createElement('section');bar.className='pm-save-feedback';bar.hidden=true;
    bar.setAttribute('aria-label',text('Page save status','Speicherstatus'));
    const message=document.createElement('span');message.setAttribute('role','status');message.setAttribute('aria-live','polite');
    const save=document.createElement('button');save.type='button';save.textContent=text('Save','Speichern');
    const original=form.querySelector('button[data-action-name="saveAndContinue"]');
    save.addEventListener('click',()=>{if(original&&!original.disabled)original.click();});
    const view=document.createElement('a');view.target='_blank';view.rel='noopener noreferrer';
    function viewLabel(label){
      const namespace='http://www.w3.org/2000/svg';
      const arrow=document.createElementNS(namespace,'svg');
      arrow.classList.add('studio-icon');
      arrow.setAttribute('aria-hidden','true');
      arrow.setAttribute('width','16');arrow.setAttribute('height','16');
      const use=document.createElementNS(namespace,'use');
      use.setAttribute('href','/assets/admin-icons.svg?v=5#arrow-up-right');
      arrow.append(use);
      view.replaceChildren(label,' ',arrow);
    }
    const close=document.createElement('button');close.type='button';close.textContent='×';close.setAttribute('aria-label',text('Dismiss notification','Hinweis schließen'));
    close.addEventListener('click',()=>bar.hidden=true);
    bar.append(message,save,view,close);document.body.append(bar);
    let saved=null;
    try{saved=JSON.parse(document.querySelector('meta[name="practice-editor-saved"]')?.content||'null');}catch{}
    const link=form.querySelector('[data-editor-view]');
    const url=saved?.url||link?.getAttribute('href');
    if(url){try{const target=new URL(url,location.href);if(target.origin===location.origin){view.href=target.href;viewLabel(text('View saved page','Gespeicherte Seite ansehen'));view.title=text('Opens the last saved version in a new tab.','Öffnet die zuletzt gespeicherte Version in einem neuen Tab.');}}catch{}}
    view.hidden=!view.hasAttribute('href');
    const dirty=()=>{
      bar.hidden=false;save.hidden=!original;
      message.textContent=text('Unsaved changes. Save to update this page.','Ungespeicherte Änderungen. Zum Übernehmen speichern.');
      if(!view.hidden)viewLabel(text('View last saved version','Zuletzt gespeicherte Version ansehen'));
    };
    form.addEventListener('input',dirty);form.addEventListener('change',dirty);form.addEventListener('care:editor-change',dirty);
    if(saved&&Number(saved.id)===Number(field.dataset.pageId)){
      bar.hidden=false;save.hidden=true;
      message.textContent=saved.published?text('Changes saved.','Änderungen gespeichert.'):text('Draft saved. It is not publicly visible.','Entwurf gespeichert. Er ist nicht öffentlich sichtbar.');
    }
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
  document.addEventListener('turbo:load',init);
})();
