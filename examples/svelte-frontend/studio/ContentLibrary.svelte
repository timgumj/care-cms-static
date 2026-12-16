<script>
 import BuilderIcon from './BuilderIcon.svelte';
 import {adminText,adminLabel} from './admin-i18n.js';
 import {layerHint} from './builder-navigation.js';
 let {library={},language='en',canUse=()=>true,dragEnabled=false,onuse=()=>{},onremove=()=>{},onstart=()=>{},onend=()=>{}}=$props();
 const t=(en,de)=>adminText(en,de,language);
 let search=$state(''),kind=$state('all');
 const title=p=>(p.labels?adminLabel(p.labels,language):null)||p.name;
 const types=$derived({section:t('Saved section','Gespeicherter Abschnitt'),page:t('Page layout','Seitenlayout'),post:t('Article layout','Artikellayout')});
 const entries=$derived(Object.values(library).filter(p=>p.kind!=='template').filter(p=>kind==='all'||(kind==='section'?p.kind==='section':p.kind!=='section')).filter(p=>(title(p)+' '+types[p.kind]+' '+p.document.nodes.map(n=>layerHint(n,p.sources)).join(' ')).toLocaleLowerCase().includes(search.trim().toLocaleLowerCase())));
 function sketch(p){const nodes=[];const walk=list=>{for(const n of list||[]){if(nodes.length>=8)return;if(n.tag==='img'||/^h[1-6]$|^p$|^a$/.test(n.tag||''))nodes.push(n.tag==='img'?'image':n.tag==='a'?'link':/^h/.test(n.tag)?'heading':'text');else walk(n.children);}};walk(p.document.nodes);return nodes.length?nodes:['heading','text'];}
</script>
<section class="content-library" aria-label={t('Content library','Inhaltsbibliothek')}>
 <label class="drawer-search"><BuilderIcon name="search" size={15}/><input type="search" aria-label={t('Search saved content','Gespeicherte Inhalte suchen')} placeholder={t('Search saved content…','Gespeicherte Inhalte suchen…')} bind:value={search}></label>
 <div class="library-filters" role="group" aria-label={t('Content type','Inhaltsart')}>
  {#each [['all',t('All','Alle')],['section',t('Sections','Abschnitte')],['layouts',t('Layouts','Layouts')]] as [key,label]}<button type="button" aria-pressed={kind===key} onclick={()=>kind=key}>{label}</button>{/each}
 </div>
 <p class="library-help">{t('Sections are added at your selection. Layouts replace the draft after confirmation. Every copy is independent.','Abschnitte werden an der Auswahl eingefügt. Layouts ersetzen den Entwurf nach Bestätigung. Jede Kopie ist unabhängig.')}</p>
 <div class="library-results" aria-live="polite">
 {#each entries as item (item.id)}
  <article class="library-card" data-library-id={item.id}>
   <div class="library-sketch" aria-hidden="true">{#each sketch(item) as part}<span class={'sketch-'+part}>{#if part==='image'}<BuilderIcon name="image" size={20}/>{/if}</span>{/each}</div>
   <div class="library-description"><small>{types[item.kind]}</small><h3>{title(item)}</h3><p>{item.document.nodes.map(n=>layerHint(n,item.sources)).filter(Boolean).join(' · ')}</p></div>
   <div class="library-card-actions"><button type="button" class="library-use" disabled={!canUse(item)} draggable={dragEnabled&&item.kind==='section'&&canUse(item)} ondragstart={e=>onstart(e,item)} ondragend={onend} onclick={()=>onuse(item)}><BuilderIcon name="plus" size={14}/>{item.kind==='section'?t('Add section','Abschnitt einfügen'):t('Use layout','Layout verwenden')}</button>{#if !item.builtin}<button type="button" class="library-delete" aria-label={t('Delete saved content: ','Gespeicherten Inhalt löschen: ')+title(item)} onclick={()=>onremove(item)}><BuilderIcon name="trash" size={14}/></button>{/if}</div>
  </article>
 {:else}<p class="library-empty">{t('No saved content matches. Try another search or save a section below.','Kein passender Inhalt. Suche ändern oder unten einen Abschnitt speichern.')}</p>{/each}
 </div>
</section>
<style>
 .content-library{color:#111;font:12px/1.5 Inter,Arial,sans-serif}.drawer-search{display:flex;align-items:center;gap:7px;margin:12px 14px;padding:7px;border:1px solid #ccc}.drawer-search input{width:100%;min-width:0;border:0;background:#fff;color:#111;font:inherit;outline-offset:3px}.library-filters{display:flex;gap:16px;padding:0 14px 10px;border-bottom:1px solid #ddd}.library-filters button{border:0;background:#fff;color:#555;padding:4px 0;font:inherit;cursor:pointer}.library-filters button[aria-pressed=true]{color:#111;font-weight:700}.library-help,.library-empty{margin:0;padding:12px 14px;color:#555;font-size:11px}.library-results{display:grid;gap:12px;padding:0 14px 14px}.library-card{border:1px solid #ddd;background:#fff;overflow:hidden}.library-sketch{display:grid;gap:5px;align-content:center;min-height:62px;padding:14px 20px;border-bottom:1px solid #ddd;grid-template-columns:repeat(2,minmax(0,1fr))}.library-sketch span{height:4px;background:#ddd;align-self:center}.library-sketch .sketch-heading{background:#111;width:80%;height:6px}.library-sketch .sketch-link{width:35%;height:7px;background:#111}.library-sketch .sketch-image{height:32px;background:#fff;border:1px solid #ddd;display:grid;place-items:center;grid-row:span 2}.library-description{padding:10px 12px}.library-description small{color:#555;font-size:10px}.library-description h3{margin:3px 0;font-size:13px;font-weight:650}.library-description p{margin:0;max-height:34px;overflow:hidden;color:#555;font-size:11px;line-height:17px}.library-card-actions{display:flex;gap:6px;padding:0 12px 12px}.library-card-actions button{display:flex;align-items:center;justify-content:center;gap:5px;min-height:30px;border:1px solid #aaa;background:#fff;color:#111;padding:6px 8px;font:inherit;cursor:pointer}.library-card-actions button:hover{border-color:#111}.library-card-actions button:disabled{opacity:.5;cursor:default}.library-use{flex:1}.library-delete{flex:none}button:focus-visible{outline:2px solid #111;outline-offset:2px}
</style>
