<script>
 import {onMount} from 'svelte';
 let {nodes,sources={},language='en',allowLinks=true,onstart=()=>{},onchange=()=>{}}=$props();
 let editor=$state(),linkOpen=$state(false),linkUrl=$state(''),linkBlank=$state(false),error=$state(''),marks=$state({});
 let savedRange=null;
 const t=(en,de)=>language==='de'?de:en;
 const copy=v=>JSON.parse(JSON.stringify(v));
 const uid=()=> 'm'+crypto.randomUUID().replaceAll('-','');
 const escape=s=>String(s).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
 const inline=new Set(['span','strong','em','b','i','u','s','small','a','br','time']);
 function index(){const map=new Map();const walk=list=>{for(const n of list){map.set(n.id,n);walk(n.children||[]);}};walk(nodes);return map;}
 function html(list){return list.map(n=>{if(n.type==='text')return escape(n.text);if(n.type!=='element'||!inline.has(n.tag))return '';const props={...(sources[n.source]?.attrs||{}),...(n.props||{})};let attrs=' data-rich-original="'+escape(n.id)+'"';if(n.tag==='a'&&props.href)attrs+=' href="'+escape(props.href)+'"';return '<'+n.tag+attrs+'>'+html(n.children||[])+(n.tag==='br'?'':'</'+n.tag+'>');}).join('');}
 function read(){const original=index(),seen=new Set();
  const walk=parent=>{const out=[];for(const child of parent.childNodes){if(child.nodeType===3){if(child.data)out.push({id:uid(),type:'text',text:child.data});continue;}if(child.nodeType!==1)continue;
   let tag=child.localName;const base=original.get(child.dataset.richOriginal);const keep=base?.type==='element'&&base.tag===tag&&!seen.has(base.id);if(keep)seen.add(base.id);
   if(!keep)tag=({b:'strong',i:'em',strike:'s'})[tag]||tag;
   if(!inline.has(tag)){out.push(...walk(child));if(['div','p'].includes(tag)&&child.nextSibling)out.push({id:uid(),type:'element',tag:'br',props:{},children:[]});continue;}
   const node=keep?copy(base):{id:uid(),type:'element',tag,props:{},children:[]};node.children=tag==='br'?[]:walk(child);
   if(tag==='a'){const href=child.getAttribute('href')||'';if(allowLinks&&safeLink(href)){node.props={...node.props,href};if(child.target==='_blank')node.props.target='_blank';else if(node.props.target)delete node.props.target;}else if(!keep){out.push(...node.children);continue;}}
   out.push(node);
  }return out;};return walk(editor);
 }
 function safeLink(url){return /^(\/(?!\/)|https:\/\/[^/]+|mailto:[^@]+@|tel:\+?[0-9]|#[a-zA-Z0-9_-]+$)/.test(url)&&!/[\x00-\x20\x7f\\<>"']/.test(url);}
 function remember(){if(!editor)return;const selection=window.getSelection();if(selection?.rangeCount&&editor.contains(selection.anchorNode)&&editor.contains(selection.focusNode)){savedRange=selection.getRangeAt(0).cloneRange();marks=Object.fromEntries(['bold','italic','underline','strikeThrough'].map(k=>[k,document.queryCommandState(k)]));}}
 function restore(whole=true){editor.focus({preventScroll:true});const selection=window.getSelection();let range=savedRange&&editor.contains(savedRange.commonAncestorContainer)?savedRange.cloneRange():null;if(!range){range=document.createRange();range.selectNodeContents(editor);}if(whole&&range.collapsed)range.selectNodeContents(editor);selection.removeAllRanges();selection.addRange(range);}
 function emit(){onchange(read());remember();}
 function command(name){onstart();restore();document.execCommand('styleWithCSS',false,false);document.execCommand(name,false,null);emit();}
 function applyLink(){if(!safeLink(linkUrl)){error=t('Use a website address, page path or email link.','Website-Adresse, Seitenpfad oder E-Mail-Link verwenden.');return;}onstart();restore();document.execCommand('createLink',false,linkUrl);const selection=window.getSelection();if(selection?.rangeCount){const range=selection.getRangeAt(0);for(const a of editor.querySelectorAll('a'))if(range.intersectsNode(a)){if(linkBlank){a.target='_blank';a.rel='noopener noreferrer';}else{a.removeAttribute('target');a.removeAttribute('rel');}}}linkOpen=false;error='';emit();}
 $effect(()=>{const markup=html(nodes);if(editor&&!editor.contains(document.activeElement))editor.innerHTML=markup;});
 onMount(()=>{const changed=()=>remember();document.addEventListener('selectionchange',changed);return()=>document.removeEventListener('selectionchange',changed);});
</script>
<section class="rich-text-panel" aria-label={t('Text formatting','Textformatierung')}>
 <div class="format-tools" role="toolbar" aria-label={t('Text formatting tools','Werkzeuge zur Textformatierung')}>
  {#each [['bold','B','Bold selected text','Ausgewählten Text fett formatieren'],['italic','I','Italic selected text','Ausgewählten Text kursiv formatieren'],['underline','U','Underline selected text','Ausgewählten Text unterstreichen'],['strikeThrough','S','Strike through selected text','Ausgewählten Text durchstreichen']] as [cmd,symbol,en,de]}<button type="button" class:pressed={marks[cmd]} aria-label={t(en,de)} title={t(en,de)} aria-pressed={!!marks[cmd]} onmousedown={e=>e.preventDefault()} onclick={()=>command(cmd)}><span class={cmd}>{symbol}</span></button>{/each}
  {#if allowLinks}<button type="button" aria-label={t('Add text link','Textlink hinzufügen')} title={t('Add text link','Textlink hinzufügen')} onmousedown={e=>e.preventDefault()} onclick={()=>{remember();linkOpen=!linkOpen;}}>{t('Link','Link')}</button><button type="button" aria-label={t('Remove text link','Textlink entfernen')} title={t('Remove text link','Textlink entfernen')} onmousedown={e=>e.preventDefault()} onclick={()=>command('unlink')}>⛓</button>{/if}
  <button type="button" aria-label={t('Clear text formatting','Textformatierung entfernen')} title={t('Clear text formatting','Textformatierung entfernen')} onmousedown={e=>e.preventDefault()} onclick={()=>command('removeFormat')}>Tx</button>
 </div>
 {#if linkOpen}<div class="link-fields"><label>{t('Link destination','Linkziel')}<input aria-label="Inline link destination" bind:value={linkUrl} placeholder="https://…"></label><label class="check"><input type="checkbox" bind:checked={linkBlank}>{t('Open in a new tab','In neuem Tab öffnen')}</label>{#if error}<p role="alert">{error}</p>{/if}<button type="button" onclick={applyLink}>{t('Apply link','Link übernehmen')}</button></div>{/if}
 <div bind:this={editor} class="rich-input" role="textbox" aria-label="Module text" aria-multiline="true" contenteditable="true" onfocus={onstart} oninput={emit} onmouseup={remember} onkeyup={remember} onclick={e=>{if(e.target.closest('a'))e.preventDefault();}} onkeydown={e=>{if((e.ctrlKey||e.metaKey)&&['b','i','u'].includes(e.key.toLowerCase())){e.preventDefault();command({b:'bold',i:'italic',u:'underline'}[e.key.toLowerCase()]);}else if(e.key==='Enter'){e.preventDefault();document.execCommand('insertLineBreak');emit();}}} onpaste={e=>{e.preventDefault();document.execCommand('insertText',false,e.clipboardData.getData('text/plain'));emit();}}></div>
 <small>{t('Edit here or directly on the page. Select words to format them; without a selection, formatting applies to the whole text module.','Hier oder direkt auf der Seite bearbeiten. Wörter zum Formatieren auswählen; ohne Auswahl wird das ganze Textmodul formatiert.')}</small>
</section>
<style>
 .rich-text-panel{margin-top:16px}.format-tools{display:flex;flex-wrap:wrap;gap:4px;padding:7px;border:1px solid #111;background:#E2F755}.format-tools button,.link-fields button{font:13px Arial,sans-serif;min-height:30px;min-width:30px;padding:5px;border:1px solid #777;background:#fff;color:#111;cursor:pointer}.format-tools button.pressed{background:#111;color:#fff}.bold{font-weight:800}.italic{font-style:italic}.underline{text-decoration:underline}.strikeThrough{text-decoration:line-through}.rich-input{box-sizing:border-box;min-height:130px;max-height:300px;overflow:auto;padding:12px;border:1px solid #999;border-top:0;background:#fff;color:#111;font:14px/1.5 Arial,sans-serif;white-space:pre-wrap;overflow-wrap:anywhere;outline-offset:2px}.rich-input :global(a){color:#111;text-decoration:underline}.rich-input :global(strong),.rich-input :global(b){font-weight:700}.rich-input :global(em),.rich-input :global(i){font-style:italic}.rich-input :global(u){text-decoration:underline}.rich-input :global(s){text-decoration:line-through}.link-fields{padding:10px;border:1px solid #111}.link-fields label{font-size:12px;display:block;margin:6px 0}.link-fields input:not([type=checkbox]){width:100%;box-sizing:border-box;padding:8px}.link-fields .check{display:flex;gap:6px;align-items:center}.rich-text-panel small{display:block;font-size:11px;line-height:1.5;color:#555;margin-top:8px}button:focus-visible,.rich-input:focus-visible{outline:2px solid #111;outline-offset:2px}
</style>
