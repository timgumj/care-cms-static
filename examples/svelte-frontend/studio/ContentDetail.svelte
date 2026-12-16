<script>
 import ContentDetail from './ContentDetail.svelte';
 import BuilderIcon from './BuilderIcon.svelte';
 import {adminText,adminFieldLabel,adminFieldHelp} from './admin-i18n.js';
 import {detailVisible} from './content-details.js';
 let {field,value='',values={},options={},language='en',contentLocale='en-AT',onchange,mediaAccess=true}= $props();
 const controlId=$props.id();
 const t=(en,de)=>adminText(en,de,language);
 const choiceLabel=key=>field.choiceLabels?.[language]?.[key]||key;
 const title=$derived(adminFieldLabel(field,language));
 const rows=$derived(Array.isArray(value)?value:[]);
 const children=$derived(field.children||[]);
 let picker=$state(),files=$state([]),search=$state(''),mediaError=$state(''),loading=$state(false),dragged=$state(-1),dropAt=$state(-1);
 const selected=$derived(field.type==='image'?(value?[value]:[]):rows);
 const candidates=$derived((options.pages||[]).filter(p=>p.locale===contentLocale&&(!search||p.title.toLowerCase().includes(search.toLowerCase()))));
 const inputType=$derived(({integer:'number',number:'number',range:'range',date:'date',time:'time',datetime:'datetime-local',email:'email',phone:'tel',url:'url',video:'url',color:'color'})[field.type]||'text');
 function update(v){onchange(v);}
 function move(index,to){if(to<0||to>=rows.length||to===index)return;const next=[...rows];const [row]=next.splice(index,1);next.splice(to,0,row);update(next);}
 function rowLabel(row,i){const first=children.find(c=>['text','textarea','date','time'].includes(c.type));return row?.[first?.key]||t('Item','Eintrag')+' '+(i+1);}
 function childValue(key,v,row=null){if(row===null)update({...value,[key]:v});else update(rows.map((item,i)=>i===row?{...item,[key]:v}:item));}
 async function openImages(){if(!mediaAccess)return;search='';mediaError='';loading=true;picker.showModal();try{const response=await fetch('/manage/media/files/?locale='+encodeURIComponent(contentLocale),{credentials:'same-origin'});if(!response.ok)throw Error();const result=await response.json();files=result.data.filter(f=>f.type==='image');}catch{mediaError=t('Could not load images.','Bilder konnten nicht geladen werden.');}finally{loading=false;}}
 function selectImage(src){if(field.type==='image'){update(src);picker.close();}else if(!rows.includes(src)&&rows.length<(field.maxItems||30))update([...rows,src]);}
 function listChange(text){update(text.split(/\r?\n/).filter(v=>v.trim()).map(v=>v.trim()));}
</script>
{#if detailVisible(field,values)}
 <div class="care-detail-control" data-detail-key={field.key} data-detail-type={field.type}>
 {#if field.type==='details'||field.type==='items'}
  <div class="care-detail-label">{title}{field.required?' *':''}</div>
  {#if field.type==='details'}
   <div class="care-detail-panel">{#each children as child (child.key)}<ContentDetail field={child} value={value?.[child.key]??''} values={typeof value==='object'?value:{}} {options} {language} {contentLocale} {mediaAccess} onchange={v=>childValue(child.key,v)}/>{/each}</div>
  {:else}
   <div class="care-detail-records">
   {#each rows as row,i}
    <details class="care-detail-record" class:drop-before={dropAt===i&&dragged>i} class:drop-after={dropAt===i&&dragged<i} open ondragover={e=>{if(dragged>=0){e.preventDefault();dropAt=i;}}} ondrop={e=>{e.preventDefault();move(dragged,i);dragged=-1;dropAt=-1;}}>
     <summary><span draggable="true" role="button" tabindex="0" aria-label={t('Move item','Eintrag verschieben')} ondragstart={e=>{dragged=i;e.dataTransfer.setData('text/plain',String(i));}} ondragend={()=>{dragged=-1;dropAt=-1;}} onkeydown={e=>{if(e.key==='ArrowUp'||e.key==='ArrowDown'){e.preventDefault();move(i,i+(e.key==='ArrowUp'?-1:1));}}}><BuilderIcon name="drag"/></span><span>{rowLabel(row,i)}</span><button type="button" aria-label={t('Remove item','Eintrag entfernen')} onclick={e=>{e.preventDefault();update(rows.filter((_,n)=>n!==i));}}><BuilderIcon name="trash"/></button></summary>
     <div class="care-detail-panel">{#each children as child (child.key)}<ContentDetail field={child} value={row[child.key]??''} values={row} {options} {language} {contentLocale} {mediaAccess} onchange={v=>childValue(child.key,v,i)}/>{/each}</div>
    </details>
   {/each}
   </div>
   <button type="button" class="care-detail-add" disabled={rows.length>=(field.maxItems||30)} onclick={()=>update([...rows,{}])}><BuilderIcon name="plus"/>{t('Add item','Eintrag hinzufügen')}</button>
  {/if}
 {:else if field.type==='image'||field.type==='gallery'}
  <div class="care-detail-label">{title}{field.required?' *':''}</div>
  <div class="care-detail-images">{#each selected as src,i}<div><img {src} alt=""><div><button type="button" onclick={()=>field.type==='image'?update(''):update(rows.filter((_,n)=>n!==i))}>{t('Remove','Entfernen')}</button>{#if field.type==='gallery'}<button type="button" disabled={i===0} aria-label={t('Move earlier','Nach vorne verschieben')} onclick={()=>move(i,i-1)}>↑</button><button type="button" disabled={i===rows.length-1} aria-label={t('Move later','Nach hinten verschieben')} onclick={()=>move(i,i+1)}>↓</button>{/if}</div></div>{/each}</div>
  {#if mediaAccess}<button type="button" onclick={openImages}><BuilderIcon name="image"/>{t('Choose image','Bild auswählen')}</button>{/if}
  <dialog class="care-detail-media" bind:this={picker}><header><h2>{t('Choose image','Bild auswählen')}</h2><button type="button" onclick={()=>picker.close()} aria-label={t('Close','Schließen')}>×</button></header><label>{t('Search images','Bilder suchen')}<input bind:value={search}/></label>{#if loading}<p role="status">{t('Loading…','Wird geladen…')}</p>{/if}{#if mediaError}<p role="alert">{mediaError}</p>{/if}<div class="care-detail-media-grid">{#each files.filter(f=>!search||f.name.toLowerCase().includes(search.toLowerCase())) as file}<button type="button" aria-pressed={selected.includes(file.src)} onclick={()=>selectImage(file.src)}><img src={file.thumbnail||file.src} alt=""><span>{file.metadata?.title||file.name}</span></button>{/each}</div></dialog>
 {:else if field.type==='related'||field.type==='link'}
  <label><span>{title}{field.required?' *':''}</span>
   <select aria-label={title} value={field.type==='related'?'':String(value).startsWith('content:')?String(value).slice(8):''} onchange={e=>{const id=e.currentTarget.value;if(field.type==='link')update(id?'content:'+id:'');else if(id&&!rows.includes(id)&&rows.length<(field.maxItems||30))update([...rows,id]);}}><option value="">{t('Choose content','Inhalt auswählen')}</option>{#each candidates as p}<option value={p.id}>{p.title}</option>{/each}</select>
  </label>
  {#if field.type==='link'}<label>{t('Or enter an address','Oder Adresse eingeben')}<input type="text" placeholder="https://" value={String(value).startsWith('content:')?'':value} oninput={e=>update(e.currentTarget.value)}/></label>
  {:else}<ul class="care-detail-selected">{#each rows as id,i}<li><span>{options.pages?.find(p=>p.id===id)?.title||id}</span><button type="button" disabled={i===0} aria-label={t('Move earlier','Nach vorne verschieben')} onclick={()=>move(i,i-1)}>↑</button><button type="button" aria-label={t('Remove','Entfernen')} onclick={()=>update(rows.filter(v=>v!==id))}>×</button></li>{/each}</ul>{/if}
 {:else if field.type==='boolean'}
  <label class="care-detail-check"><input type="checkbox" checked={value==='1'||value===true} onchange={e=>update(e.currentTarget.checked?'1':'')}/><span>{title}</span></label>
 {:else if field.type==='multiple'||field.type==='radio'}
  <fieldset class="care-detail-choices"><legend>{title}{field.required?' *':''}</legend>{#each field.options||[] as option}<label class="care-detail-check"><input type={field.type==='multiple'?'checkbox':'radio'} name={controlId} value={option} checked={field.type==='multiple'?rows.includes(option):value===option} onchange={e=>update(field.type==='multiple'?(e.currentTarget.checked?[...rows,option]:rows.filter(v=>v!==option)):option)}/><span>{choiceLabel(option)}</span></label>{/each}</fieldset>
 {:else if field.type==='select'||field.type==='directory'||field.type==='icon'}
  <label><span>{title}{field.required?' *':''}</span><select aria-label={title} value={value||''} onchange={e=>update(e.currentTarget.value)}><option value="">{t('Select','Auswählen')}</option>{#each field.type==='directory'?Object.entries(options.directories?.[field.source]||{}):field.type==='icon'?(options.icons||[]).map(v=>[v,options.iconLabels?.[v]||v]):(field.options||[]).map(v=>[v,choiceLabel(v)]) as [key,label]}<option value={key}>{label}</option>{/each}</select></label>
 {:else if field.type==='date_span'}
  <fieldset class="care-detail-period"><legend>{title}</legend><label>{t('Start date','Startdatum')}<input type="date" value={value?.start||''} oninput={e=>update({...value,start:e.currentTarget.value})}/></label><label>{t('End date','Enddatum')}<input type="date" min={value?.start||undefined} value={value?.end||''} oninput={e=>update({...value,end:e.currentTarget.value})}/></label></fieldset>
 {:else if field.type==='table'}
  <div class="care-detail-label">{title}</div><div class="care-detail-table">{#each rows as row,i}<div>{#each row as cell,j}<input aria-label={title+' '+(i+1)+' / '+(j+1)} value={cell} oninput={e=>update(rows.map((r,n)=>n===i?r.map((v,k)=>k===j?e.currentTarget.value:v):r))}/>{/each}<button type="button" aria-label={t('Remove row','Zeile entfernen')} onclick={()=>update(rows.filter((_,n)=>n!==i))}>×</button></div>{/each}</div><div class="care-detail-actions"><button type="button" disabled={rows.length>=(field.maxItems||30)} onclick={()=>update([...rows,Array(rows[0]?.length||2).fill('')])}>{t('Add row','Zeile hinzufügen')}</button><button type="button" disabled={!rows.length||(rows[0]?.length||0)>=12} onclick={()=>update(rows.map(row=>[...row,'']))}>{t('Add column','Spalte hinzufügen')}</button></div>
 {:else if ['list','tags','files'].includes(field.type)}
  <label><span>{title}{field.required?' *':''}</span><textarea rows="3" placeholder={field.type==='files'?'https://':field.placeholder||''} value={rows.join('\n')} oninput={e=>listChange(e.currentTarget.value)}></textarea></label><small>{field.type==='files'?t('One public download address per line. Private files stay private.','Eine öffentliche Download-Adresse pro Zeile. Private Dateien bleiben privat.'):t('One item per line.','Ein Eintrag pro Zeile.')}</small>
 {:else if field.type==='textarea'}
  <label><span>{title}{field.required?' *':''}</span><textarea aria-label={title} rows="3" maxlength={field.maxLength||5000} placeholder={field.placeholder||''} value={value||''} oninput={e=>update(e.currentTarget.value)}></textarea></label>
 {:else}
  <label><span>{title}{field.required?' *':''}</span><input aria-label={title} type={inputType} value={value|| (field.type==='color'?'#55f78b':'')} min={field.min} max={field.max} step={field.step||(field.type==='integer'?1:['number','range'].includes(field.type)?'any':undefined)} maxlength={field.maxLength||500} placeholder={field.placeholder||''} oninput={e=>update(e.currentTarget.value)}/>{#if field.type==='range'}<output>{value||field.min||0}</output>{/if}</label>
 {/if}
 {#if field.help}<small>{adminFieldHelp(field,language)}</small>{/if}
 {#if field.shared}<small class="care-detail-shared">{t('Shared between translations','Zwischen Übersetzungen geteilt')}</small>{/if}
 </div>
{/if}
<style>
 .care-detail-record.drop-before{border-top:2px solid #111}.care-detail-record.drop-after{border-bottom:2px solid #111}
 .care-detail-control{display:grid;gap:8px;min-width:0;margin:0;padding:12px;border:1px solid #ddd;background:#fff;color:#111;box-sizing:border-box;font-size:12px;line-height:1.5}.care-detail-control label{display:grid!important;gap:6px;min-width:0;margin:0!important;color:#111}.care-detail-label{font-weight:600}.care-detail-control :is(input:not([type=checkbox],[type=radio]),select,textarea){box-sizing:border-box;width:100%;min-width:0;max-width:100%;min-height:34px;padding:7px 9px;border:1px solid #aaa;background:#fff;color:#111;font:inherit;border-radius:0}.care-detail-control :is(input,select,textarea):focus{outline:1px solid #111;outline-offset:0}.care-detail-control small{font-size:11px;color:#666;line-height:1.5}.care-detail-control button{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:30px;padding:5px 8px;border:1px solid #aaa;background:#fff!important;color:#111!important;box-shadow:none!important;font:inherit;border-radius:0;cursor:pointer}.care-detail-control button:hover{border-color:#111;background:#fff!important;color:#111!important}.care-detail-control button:disabled{opacity:.45;cursor:default}.care-detail-control :global(svg){width:14px;height:14px;flex:none}.care-detail-panel{display:grid;gap:8px;min-width:0;padding:8px}.care-detail-panel :global(.care-detail-control){padding:10px}.care-detail-records{display:grid;gap:8px}.care-detail-record{min-width:0;margin:0;border:1px solid #aaa}.care-detail-record summary{display:flex;align-items:center;gap:8px;padding:8px;list-style:none;background:#fff;cursor:pointer;min-width:0}.care-detail-record summary::-webkit-details-marker{display:none}.care-detail-record summary>span:nth-child(2){flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.care-detail-record summary>span:first-child{display:grid;place-items:center;cursor:grab;padding:4px}.care-detail-record summary button{flex:none;padding:4px;min-height:24px}.care-detail-check{display:flex!important;align-items:center;gap:8px!important}.care-detail-check input{appearance:auto;width:15px;height:15px;margin:0;accent-color:#111;min-height:0}.care-detail-choices,.care-detail-period{display:grid;gap:8px;min-width:0;margin:0;padding:10px;border:1px solid #ddd}.care-detail-images{display:flex;gap:8px;flex-wrap:wrap}.care-detail-images>div{max-width:100%;width:112px}.care-detail-images img{width:100%;height:78px;object-fit:cover}.care-detail-images>div>div,.care-detail-actions{display:flex;gap:5px;flex-wrap:wrap}.care-detail-selected{list-style:none;margin:0;padding:0;display:grid;gap:5px}.care-detail-selected li{display:flex;align-items:center;gap:5px;min-width:0}.care-detail-selected li>span{flex:1;overflow:hidden;text-overflow:ellipsis}.care-detail-table{display:grid;gap:4px;overflow:auto;scrollbar-width:none}.care-detail-table>div{display:flex;gap:4px}.care-detail-table input{min-width:60px!important}.care-detail-media{padding:16px;border:1px solid #111;width:min(760px,calc(100vw - 48px));max-height:80dvh;background:#fff;color:#111;box-sizing:border-box}.care-detail-media::backdrop{background:#0007}.care-detail-media header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}.care-detail-media h2{margin:0;font-size:16px}.care-detail-media-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(100px,1fr));gap:10px;margin-top:12px}.care-detail-media-grid button{display:flex;flex-direction:column;min-width:0;padding:5px}.care-detail-media-grid button[aria-pressed=true]{border:2px solid #111}.care-detail-media-grid img{width:100%;height:85px;object-fit:cover}.care-detail-media-grid span{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px}
</style>
