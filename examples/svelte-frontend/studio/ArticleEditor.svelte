<script>
 import {adminText,adminLabel,adminFieldLabel,adminFieldHelp} from './admin-i18n.js';
 import {onMount,tick,untrack} from 'svelte';
 import ContentDetail from './ContentDetail.svelte';
 import {detailApplies} from './content-details.js';
 import BuilderIcon from './BuilderIcon.svelte';
 import PermalinkEditor from './PermalinkEditor.svelte';
 import EditorToolbar from './EditorToolbar.svelte';
 import EditorFullscreenButton from './EditorFullscreenButton.svelte';
 import {editorFocus} from './editor-focus.js';
 import InlineTextEditor from './InlineTextEditor.svelte';
 import './article-editor.css';

 let {config:initialConfig}=$props();
 const config=untrack(()=>initialConfig);
 const t=(en,de)=>adminText(en,de,config.language);
 const paragraph=()=>({id:'post-paragraph',type:'element',module:'paragraph',tag:'p',props:{},children:[]});
 function initialNodes(){
  const nodes=config.body?.document.nodes;
  if(nodes?.length===1&&nodes[0].id==='post-paragraph'&&nodes[0].children?.length===1&&nodes[0].children[0].id==='post-text'&&nodes[0].children[0].text==='Write your article here.')return [paragraph()];
  return nodes??[paragraph()];
 }
 function suggestedSlug(value){
  return value.toLowerCase().replaceAll('ä','ae').replaceAll('ö','oe').replaceAll('ü','ue').replaceAll('ß','ss')
   .normalize('NFKD').replace(/\p{Mark}/gu,'').replace(/[^a-z0-9]+/g,'-').slice(0,100).replace(/^-|-$/g,'');
 }
 function bodyText(nodes){
  return nodes.map(node=>node.type==='text'?node.text:bodyText(node.children||[])+
   (['p','h2','h3','h4','h5','h6','li','blockquote','br','hr','figcaption'].includes(node.tag)?' ':'')).join('');
 }
 const initialEntry=config.page;
 let entry=$state(initialEntry),nodes=$state(initialNodes()),publishedPath=$state(config.publishedPath);
 let title=$state(initialEntry?.title??''),slug=$state(initialEntry?.path.split('/').filter(Boolean).at(-1)??'');
 let urlPath=$state(initialEntry?.path??'');
 let locale=$state(initialEntry?.locale??config.defaultLocale);
 let category=$state(initialEntry?.category??(config.categories[config.defaultCategory]?config.defaultCategory:Object.keys(config.categories)[0]));
 let excerpt=$state(initialEntry?.description??''),seoTitle=$state(initialEntry?.seoTitle??'');
 let featuredImage=$state(initialEntry?.featuredImage??''),featuredAlt=$state(initialEntry?.featuredAlt??'');
 let customFields=$state({...initialEntry?.fields});
 let form=$state(),alert=$state(),bodyEditor=$state(),preview=$state(),media=$state(),mediaFrame=$state();
 let previewHtml=$state(''),mediaTarget=$state(''),busy=$state(false),dirty=$state(false),error=$state(''),notice=$state(''),fullscreen=$state(true);
 const caps=config.permissions,rules=config.rules;
 const published=$derived(!!publishedPath);
 const editDetails=$derived(rules.metadata&&(caps.settings||caps.posts));
 const editTitle=$derived(!entry||editDetails);
 const pagePrefix=$derived(entry?entry.path.replace(/[^/]+\/$/,''):(config.languagePrefixes?.[locale]||'/articles/'));
 const fallbackSlug=$derived(entry?.path.split('/').filter(Boolean).at(-1)??suggestedSlug(title));
 const fieldDefs=$derived(config.fieldDefs.filter(field=>detailApplies(field,{kind:'article',category})));
 const wordCount=$derived(bodyText(nodes).trim().split(/\s+/).filter(Boolean).length);
 const documentTitle=$derived(title.trim()||t('New article','Neuer Artikel'));
 const toolbarStatus=$derived(dirty?t('Unsaved changes','Ungespeicherte Änderungen'):published?t('Published','Veröffentlicht'):t('Draft','Entwurf'));

 function changed(){dirty=true;notice='';error='';}
 function mediaPicker(target){mediaTarget=target;media.showModal();}
 function receiveMedia(event){
  if(event.origin!==location.origin||event.source!==mediaFrame?.contentWindow||event.data?.type!=='care:media-select'||typeof event.data.source!=='string')return;
  const source=event.data.source;
  const target=mediaTarget;
  media.close();
  if(target==='featured'){
   featuredImage=source;
   changed();
  }else if(target==='body')bodyEditor?.insertImage(source);
 }
 async function request(url,values){
  const response=await fetch(url,{
   method:'POST',credentials:'same-origin',
   headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-Token':config.token},
   body:JSON.stringify(values),
  });
  const result=await response.json().catch(()=>null);
  if(!response.ok||!result)throw new Error(result?.error||t('Could not complete the article action.','Artikelaktion konnte nicht abgeschlossen werden.'));
  return result;
 }
 async function run(intent){
  if(busy||!form.reportValidity())return false;
  busy=true;
  error='';
  notice='';
  const document={version:1,nodes};
  const details=editDetails?{description:excerpt,seoTitle,category,fields:customFields}:{};
  const image=caps.images?{featuredImage,featuredAlt}:{};
  const nextPath=urlPath||(slug?pagePrefix+slug+'/':entry?.path);
  try{
   const result=entry
    ?await request('/manage/builder/'+entry.id+'/'+(intent==='preview'?'preview/':'save/'),{
     version:entry.version,document,publish:intent==='publish',readOnly:true,
     fields:{title,...details,...image,...(caps.settings&&nextPath&&nextPath!==entry.path?{path:nextPath}:{})},
    })
    :await request('/manage/articles/compose/',{intent,document,title,slug,locale,category,...details,...image});
   if(intent==='preview'){
    previewHtml=result.html;
    preview.showModal();
   }else{
    const firstSave=!entry;
    entry=result.page;urlPath=entry.path;
    slug=entry.path.split('/').filter(Boolean).at(-1);
    if(intent==='publish')publishedPath=entry.path;
    notice=intent==='publish'?t('Article published.','Artikel veröffentlicht.'):t('Draft saved.','Entwurf gespeichert.');
    dirty=false;
    if(firstSave)history.replaceState(null,'','/manage/edit/'+entry.id+'/');
   }
   return true;
  }catch(e){
   error=e.message;
   await tick();
   alert?.focus();
   return false;
  }
  finally{busy=false;}
 }
 async function visualEditor(){
  if((!entry||dirty)&&!await run('draft'))return;
  location.assign('/manage/builder/'+entry.id+'/?from=article');
 }
 function keyboard(event){
  if(event.key==='Escape'&&!preview?.open&&!media?.open)fullscreen=false;
  if((event.ctrlKey||event.metaKey)&&!event.altKey&&event.key.toLowerCase()==='s'){
   event.preventDefault();
   run('draft');
  }
 }
 onMount(()=>{
  const preventExit=event=>{if(dirty){event.preventDefault();event.returnValue='';}};
  window.addEventListener('beforeunload',preventExit);
  return ()=>window.removeEventListener('beforeunload',preventExit);
 });
</script>

<svelte:window onmessage={receiveMedia} onkeydown={keyboard}/>

<div class="care-editor-shell article-shell" class:fullscreen use:editorFocus={fullscreen}>
 <EditorToolbar label={t('Article editor tools','Artikeleditor-Werkzeuge')}>
  {#snippet context()}
   {#if fullscreen}<EditorFullscreenButton active={true} {t} onclick={()=>fullscreen=false}/>{/if}
   <a href="/manage/articles/" aria-label={t('Exit','Beenden')} title={t('Exit to articles','Zurück zu Artikeln')}>{t('Exit','Beenden')}</a>
   <strong class="toolbar-page-name" title={documentTitle}>{documentTitle}</strong>
   <span class="toolbar-status">{toolbarStatus}</span>
  {/snippet}
  {#snippet actions()}
   <button type="button" aria-label={t('Preview article','Artikelvorschau')} title={t('Preview article','Artikelvorschau')} disabled={busy} onclick={()=>run('preview')}>
    <BuilderIcon name="preview" size={17}/><span class="toolbar-action-label">{t('Preview','Vorschau')}</span>
   </button>
   {#if config.fullScreen&&!fullscreen}<EditorFullscreenButton active={fullscreen} {t} onclick={()=>fullscreen=!fullscreen}/>{/if}
   <button type="button" aria-label={t('Open visual editor','Visuellen Editor öffnen')} title={t('Open visual editor','Visuellen Editor öffnen')} disabled={busy} onclick={visualEditor}>
    <BuilderIcon name="wireframe" size={17}/><span class="toolbar-action-label">{t('Visual editor','Visueller Editor')}</span>
   </button>
  {/snippet}
  {#snippet saveControls()}
   <button type="button" class="care-toolbar-primary" disabled={busy} onclick={()=>run('draft')}>{busy?t('Working…','Wird bearbeitet…'):t('Save','Speichern')}</button>
  {/snippet}
 </EditorToolbar>
<div class="article-composer">
 <header class="article-top care-screen-heading">
  <h1>{entry?t('Edit article','Artikel bearbeiten'):t('New article','Neuer Artikel')}</h1>
  {#if !entry&&config.useLayouts}<a class="article-button" href="/manage/new/?kind=article&mode=design">{t('Start from a layout','Mit einem Layout beginnen')}</a>{/if}
 </header>
 <div class="article-feedback" aria-live="polite">
  {#if error}<p role="alert" tabindex="-1" bind:this={alert}>{error}</p>{:else if notice}<p role="status">{notice}</p>{/if}
 </div>
 <form bind:this={form} onsubmit={event=>{event.preventDefault();run('draft');}} class="article-layout">
  <fieldset class="article-writing" disabled={busy}>
   <label class="article-title-label">
    {t('Title','Titel')}
    <input class="article-title" name="title" placeholder={t('Enter article title','Artikeltitel eingeben')} required maxlength="255" bind:value={title} readonly={!editTitle} oninput={changed}>
   </label>
   <section class="article-card article-body">
    <header class="article-card-heading">
     <h2>{t('Article body','Artikeltext')}</h2>
     {#if caps.text&&caps.images&&config.mediaAccess&&config.allowImages&&rules.modules}
      <button type="button" class="article-button" onclick={()=>mediaPicker('body')}><BuilderIcon name="image" size={16}/>{t('Add media','Medien hinzufügen')}</button>
     {/if}
    </header>
    <div inert={busy}>
     <InlineTextEditor bind:this={bodyEditor} {nodes} sources={config.body?.sources||{}} language={config.language}
       article={true} readOnly={!caps.text} allowAlignment={false} formatting={rules.formatting} allowBlocks={rules.modules}
       paragraphs={rules.modules&&config.allowParagraphs} headings={config.allowHeadings} divider={config.allowDividers}
       allowLinks={caps.links&&rules.links&&rules.formatting}
       onchange={next=>{nodes=next;changed();}}/>
    </div>
    <footer class="article-word-count">{t('Words','Wörter')} <span>{wordCount}</span></footer>
   </section>
   {#if !entry||editDetails}
    <details class="article-card" open>
     <summary>{t('Article URL','Artikel-URL')}</summary>
     <div class="article-fields">
      <PermalinkEditor origin={config.origin||location.origin} path={entry?(urlPath||entry.path):pagePrefix+(slug||fallbackSlug||'article')+'/'} prefix={entry?'/':pagePrefix} editable={!entry||!!caps.settings} language={config.language} onchange={next=>{if(entry)urlPath=next;else slug=next.slice(pagePrefix.length).replace(/\/$/,'');changed();}}/>
     </div>
    </details>
   {/if}
   {#if editDetails}
    <details class="article-card" open>
     <summary>{t('Excerpt','Kurzbeschreibung')}</summary>
     <div class="article-fields">
      <label class="article-control"><span class="article-sr-only">{t('Excerpt','Kurzbeschreibung')}</span><textarea name="description" rows="3" maxlength="500" bind:value={excerpt} oninput={changed}></textarea></label>
      <p class="article-note">{t('A short summary for article listings and previews.','Eine kurze Zusammenfassung für Artikellisten und Vorschauen.')}</p>
     </div>
    </details>
    <details class="article-card">
     <summary>{t('Search appearance','Darstellung in der Suche')}</summary>
     <div class="article-fields"><label>{t('SEO title','SEO-Titel')}<input maxlength="255" placeholder={title} bind:value={seoTitle} oninput={changed}></label></div>
    </details>
    {#if fieldDefs.length}
     <details class="article-card" open>
      <summary>{t('Custom fields','Eigene Felder')}</summary>
      <div class="article-fields article-custom-fields">
       {#each fieldDefs as field (field.key)}
        <ContentDetail {field} value={customFields[field.key]??''} values={customFields} options={config.fieldOptions||{}} language={config.language} contentLocale={locale} mediaAccess={config.mediaAccess} onchange={value=>{customFields[field.key]=value;changed();}}/>
       {/each}
      </div>
     </details>
    {/if}
   {/if}
  </fieldset>

  <aside class="article-sidebar" aria-label={t('Article settings','Artikeleinstellungen')}>
   <fieldset disabled={busy}>
    <section class="article-card">
     <header class="article-card-heading"><h2>{t('Publishing','Veröffentlichung')}</h2></header>
     <div class="article-fields">
      <div class="article-actions">
       <button class="article-button" type="submit">{t('Save draft','Entwurf speichern')}</button>
       <button class="article-button" type="button" onclick={()=>run('preview')}><BuilderIcon name="preview" size={16}/>{t('Preview','Vorschau')}</button>
      </div>
      <dl class="article-status">
       <dt>{t('Status','Status')}</dt>
       <dd>{published?t('Published','Veröffentlicht'):t('Draft','Entwurf')}</dd>
       {#if published}<dt>{t('Public article','Öffentlicher Artikel')}</dt><dd><a href={publishedPath} target="_blank" rel="noopener">{t('View','Ansehen')} ↗</a></dd>{/if}
      </dl>
     </div>
     {#if caps.publish}
      <footer class="article-publish">
       <button class="article-button article-primary" type="button" onclick={()=>run('publish')}>{published?t('Publish changes','Änderungen veröffentlichen'):t('Publish article','Artikel veröffentlichen')}</button>
      </footer>
     {/if}
    </section>
    {#if !entry||editDetails}
     <details class="article-card" open>
      <summary>{t('Organization','Zuordnung')}</summary>
      <div class="article-fields">
       <label>{t('Category','Kategorie')}<select name="category" aria-label={t('Category','Kategorie')} bind:value={category} onchange={changed}>{#each Object.entries(config.categories) as [key,label]}<option value={key}>{label}</option>{/each}</select></label>
       {#if !entry}
        <label>{t('Language','Sprache')}<input readonly value={config.localeNames?.[locale]||locale}/></label>
       {/if}
      </div>
     </details>
    {/if}
    {#if caps.images||featuredImage}
     <details class="article-card" open>
      <summary>{t('Featured image','Beitragsbild')}</summary>
      <div class="article-fields">
       {#if featuredImage}
        <img class="article-featured" src={featuredImage} alt={featuredAlt}>
       {/if}
       {#if caps.images}
        {#if config.mediaAccess}<button class="article-button" type="button" onclick={()=>mediaPicker('featured')}><BuilderIcon name="image" size={16}/>{featuredImage?t('Replace image','Bild ersetzen'):t('Choose featured image','Beitragsbild auswählen')}</button>{/if}
        {#if featuredImage}
         <label>{t('Alternative text','Alternativtext')}<input maxlength="300" bind:value={featuredAlt} oninput={changed}></label>
         <button class="article-text-button" type="button" onclick={()=>{featuredImage='';featuredAlt='';changed();}}>{t('Remove featured image','Beitragsbild entfernen')}</button>
        {/if}
       {/if}
      </div>
     </details>
    {/if}
   </fieldset>
  </aside>
 </form>

 <dialog bind:this={preview} class="article-dialog">
  <header><h2>{t('Article preview','Artikelvorschau')}</h2><button class="article-button" type="button" aria-label={t('Close preview','Vorschau schließen')} onclick={()=>preview.close()}><BuilderIcon name="close"/></button></header>
  {#if previewHtml}<iframe title={t('Article preview','Artikelvorschau')} sandbox="allow-same-origin" srcdoc={previewHtml}></iframe>{/if}
 </dialog>
 <dialog bind:this={media} class="article-dialog" onclose={()=>mediaTarget=''}>
  <header><h2>{t('Media library','Medienbibliothek')}</h2><button class="article-button" type="button" aria-label={t('Close media library','Medienbibliothek schließen')} onclick={()=>media.close()}><BuilderIcon name="close"/></button></header>
  {#if mediaTarget}<iframe bind:this={mediaFrame} title={t('Article media library','Artikel-Medienbibliothek')} src="/manage/library/?picker=1"></iframe>{/if}
 </dialog>
</div>
</div>
