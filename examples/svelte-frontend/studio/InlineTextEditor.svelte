<script>
 import {adminText,adminLabel} from './admin-i18n.js';
 import BuilderIcon from './BuilderIcon.svelte';
 import {onMount,tick} from 'svelte';
 let {nodes,sources={},language='en',allowLinks=true,allowBlocks=false,allowAlignment=true,article=false,formatting=true,headings=true,divider=true,paragraphs=true,readOnly=false,align='inherit',onalign=()=>{},onstart=()=>{},onchange=()=>{}}=$props();
 let editor=$state(),linkOpen=$state(false),linkUrl=$state(''),linkBlank=$state(false),error=$state(''),characters=$state(false),marks=$state({});
 let mode=$state('visual'),sourceText=$state(''),sourceError=$state(''),sourceInput=$state();
 let savedRange=null;
 const t=(en,de)=>adminText(en,de,language);
 const copy=v=>JSON.parse(JSON.stringify(v));
 const uid=()=> 'm'+crypto.randomUUID().replaceAll('-','');
 const escape=s=>String(s).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
 const articleMedia=new Set(['img','figure','figcaption']);
 const inline=new Set(['span','strong','em','b','i','u','s','sub','sup','small','a','br','time','p','div','ul','ol','li','blockquote','h1','h2','h3','h4','h5','h6','hr']);
 function index(){const map=new Map();const walk=list=>{for(const n of list){map.set(n.id,n);walk(n.children||[]);}};walk(nodes);return map;}
 function html(list){return list.map(n=>{if(n.type==='text')return escape(n.text);if(n.type!=='element'||!supported(n.tag))return '';const props={...(sources[n.source]?.attrs||{}),...(n.props||{})};let attrs=' data-rich-original="'+escape(n.id)+'"';if(n.tag==='a'&&props.href)attrs+=' href="'+escape(props.href)+'"';
  if(n.tag==='a'&&props.target==='_blank')attrs+=' target="_blank" rel="noopener noreferrer"';
  if(article&&n.tag==='img')attrs+=' src="'+escape(props.src||'')+'" alt="'+escape(props.alt||'')+'"';
  const children=n.children||[];
  const contents=article&&n.tag==='p'&&!children.length?'<br data-empty-paragraph>':html(children);
  return '<'+n.tag+attrs+'>'+contents+(['br','hr','img'].includes(n.tag)?'':'</'+n.tag+'>');}).join('');}
 function supported(tag){return inline.has(tag)||article&&articleMedia.has(tag);}
 function read(root=editor){const original=index(),seen=new Set();
  const walk=parent=>{const out=[];for(const child of parent.childNodes){if(child.nodeType===3){if(child.data)out.push({id:uid(),type:'text',text:child.data});continue;}if(child.nodeType!==1)continue;
   let tag=child.localName;
   if(article&&tag==='br'&&child.hasAttribute('data-empty-paragraph'))continue;
   const base=original.get(child.dataset.richOriginal);const keep=base?.type==='element'&&base.tag===tag&&!seen.has(base.id);if(keep)seen.add(base.id);
   if(!keep)tag=({b:'strong',i:'em',strike:'s',...(article?{div:'p'}:{})})[tag]||tag;
   if(!supported(tag)||(!article&&!allowBlocks&&['p','div','ul','ol','li','blockquote','h1','h2','h3','h4','h5','h6','hr'].includes(tag))){out.push(...walk(child));if(['div','p'].includes(tag)&&child.nextSibling)out.push({id:uid(),type:'element',tag:'br',props:{},children:[]});continue;}
   const node=keep?copy(base):{id:uid(),type:'element',tag,props:{},children:[]};node.children=['br','hr','img'].includes(tag)?[]:walk(child);
   if(child.hasAttribute('title'))node.props.title=child.getAttribute('title');
   if(tag==='a'){const href=child.getAttribute('href')||'';if(allowLinks&&safeLink(href)){node.props={...node.props,href};if(child.target==='_blank')node.props.target='_blank';else if(sources[node.source]?.attrs?.target==='_blank')node.props.target='_self';else if(node.props.target)delete node.props.target;}else if(!keep){out.push(...node.children);continue;}}
   if(article&&tag==='img'&&!keep){
    const src=child.getAttribute('src')||'';
    if(!/^\/(?:assets|uploads|theme|demo-media|optimized-images)\/[a-zA-Z0-9/_.-]+\.(?:webp|png|jpe?g|gif|avif)$/i.test(src))continue;
    node.props={src,alt:child.getAttribute('alt')||''};
   }
   if(article&&tag===child.localName)child.dataset.richOriginal=node.id;
   out.push(node);
  }return out;};return walk(root);
 }
 function safeLink(url){return /^(\/(?!\/)|https:\/\/[^/]+|mailto:[^@]+@|tel:\+?[0-9]|#[a-zA-Z0-9_-]+$)/.test(url)&&!/[\x00-\x20\x7f\\<>"']/.test(url);}
 function remember(){if(!editor)return;const selection=window.getSelection();if(selection?.rangeCount&&editor.contains(selection.anchorNode)&&editor.contains(selection.focusNode)){savedRange=selection.getRangeAt(0).cloneRange();marks=Object.fromEntries(['bold','italic','underline','strikeThrough','subscript','superscript'].map(k=>[k,document.queryCommandState(k)]));}}
 function restore(whole=true,end=false){editor.focus({preventScroll:true});const selection=window.getSelection();let range=savedRange&&editor.contains(savedRange.commonAncestorContainer)?savedRange.cloneRange():null;if(!range){range=document.createRange();range.selectNodeContents(editor);if(end)range.collapse(false);}if(whole&&range.collapsed)range.selectNodeContents(editor);selection.removeAllRanges();selection.addRange(range);}
 function emit(){onchange(read());remember();}
 function command(name,value=null){onstart();restore(!article);document.execCommand('styleWithCSS',false,false);document.execCommand(name,false,value);emit();}
 function symbol(value){onstart();restore(false);document.execCommand('insertText',false,value);characters=false;emit();}
 function applyLink(){if(!safeLink(linkUrl)){error=t('Use a website address, page path or email link.','Website-Adresse, Seitenpfad oder E-Mail-Link verwenden.');return;}onstart();restore(!article);document.execCommand('createLink',false,linkUrl);const selection=window.getSelection();if(selection?.rangeCount){const range=selection.getRangeAt(0);for(const a of editor.querySelectorAll('a'))if(range.intersectsNode(a)){if(linkBlank){a.target='_blank';a.rel='noopener noreferrer';}else{a.removeAttribute('target');a.removeAttribute('rel');}}}linkOpen=false;error='';emit();}
 export async function insertImage(source){
  if(mode==='source'){if(!applySource())return;mode='visual';await tick();}
  if(!article||readOnly||!editor)return;
  onstart();
  restore(false,true);
  document.execCommand('insertHTML',false,'<img src="'+escape(source)+'" alt="">');
  emit();
 }
 function sourceMarkup(){return html(nodes).replace(/ data-rich-original="[^"]*"/g,'');}
 function applySource(){
  const template=document.createElement('template');template.innerHTML=sourceText;
  try{
   if(sourceText.length>200000)throw Error(t('Text HTML is too large.','Text-HTML ist zu groß.'));
   for(const node of template.content.querySelectorAll('*')){
    const tag=node.localName;
    if(!supported(tag))throw Error(t('Use text formatting HTML only. Scripts and layout code are not supported here.','Nur HTML zur Textformatierung verwenden. Skripte und Layout-Code werden hier nicht unterstützt.'));
    for(const attr of node.attributes)if(!(['title',...(tag==='a'?['href','target','rel']:[]),...(article&&tag==='img'?['src','alt']:[])].includes(attr.name)))throw Error(t('Use text formatting HTML only. Scripts and layout code are not supported here.','Nur HTML zur Textformatierung verwenden. Skripte und Layout-Code werden hier nicht unterstützt.'));
    if(tag==='a'&&node.hasAttribute('href')&&(!allowLinks||!safeLink(node.getAttribute('href'))))throw Error(t('Use a website address, page path or email link.','Website-Adresse, Seitenpfad oder E-Mail-Link verwenden.'));
    if(tag==='a'&&node.hasAttribute('target')&&!['_self','_blank'].includes(node.target))throw Error(t('Choose a supported link target.','Unterstütztes Linkziel wählen.'));
    if(tag==='img'&&!/^\/(?:assets|uploads|theme|demo-media|optimized-images)\/[a-zA-Z0-9/_.-]+\.(?:webp|png|jpe?g|gif|avif)$/i.test(node.getAttribute('src')||''))throw Error(t('Choose an image from the library.','Wählen Sie ein Bild aus der Mediathek.'));
   }
   // Reuse identities where possible without exposing internal references in HTML mode.
   const old=[];const collect=list=>{for(const n of list){if(n.type==='element'&&supported(n.tag)){old.push(n);collect(n.children||[]);}}};collect(nodes);
   let cursor=0;for(const node of template.content.querySelectorAll('*')){const found=old.findIndex((n,i)=>i>=cursor&&n.tag===node.localName);if(found>=0){node.dataset.richOriginal=old[found].id;cursor=found+1;}}
   sourceError='';sourceInput?.setCustomValidity('');
   if(sourceText!==sourceMarkup())onchange(read(template.content));
   return true;
  }catch(e){sourceError=e.message;sourceInput?.setCustomValidity(sourceError);return false;}
 }
 function switchMode(next){if(mode===next)return;if(next==='source'){sourceText=sourceMarkup();sourceError='';}else if(!applySource()){sourceInput?.reportValidity();return;}mode=next;linkOpen=false;characters=false;}
 function handleEditorKey(e){
  if(readOnly)return;
  const key=e.key.toLowerCase();
  if((e.ctrlKey||e.metaKey)&&['b','i','u'].includes(key)){
   e.preventDefault();
   if(formatting)command({b:'bold',i:'italic',u:'underline'}[key]);
  }else if(e.key==='Enter'){
   e.preventDefault();
   if(article){
    document.execCommand('defaultParagraphSeparator',false,'p');
    document.execCommand(paragraphs&&!e.shiftKey?'insertParagraph':'insertLineBreak');
   }else{
    const anchor=window.getSelection()?.anchorNode;
    const parent=anchor?.nodeType===1?anchor:anchor?.parentElement;
    document.execCommand(allowBlocks&&parent?.closest('li')?'insertParagraph':'insertLineBreak');
   }
   emit();
  }
 }
 $effect(()=>{const markup=html(nodes);if(editor&&!editor.contains(document.activeElement))editor.innerHTML=markup;});
 onMount(()=>{const changed=()=>remember();document.addEventListener('selectionchange',changed);return()=>document.removeEventListener('selectionchange',changed);});
</script>
<section class="rich-text-panel" class:article-editor={article} aria-label={t('Text formatting','Textformatierung')}>
 {#if formatting&&!readOnly}<div class="text-editor-modes" role="group" aria-label={t('Text editing mode','Textbearbeitungsmodus')}><button type="button" aria-pressed={mode==='visual'} onclick={()=>switchMode('visual')}>{t('Visual','Visuell')}</button><button type="button" aria-pressed={mode==='source'} onclick={()=>switchMode('source')}>{t('Text','Text')}</button></div>{/if}
 {#if !readOnly&&mode==='visual'}<div class="format-tools" role="toolbar" aria-label={t('Text formatting tools','Werkzeuge zur Textformatierung')}>
 {#if allowBlocks&&formatting}<select aria-label={t('Text block format','Textblock-Format')} title={t('Paragraph or heading','Absatz oder Überschrift')} onchange={e=>command('formatBlock',e.currentTarget.value)}><option value="p">{t('Paragraph','Absatz')}</option>{#each (headings?(article?['h2','h3','h4','h5','h6']:['h1','h2','h3','h4','h5','h6']):[]) as tag}<option value={tag}>{tag.toUpperCase()}</option>{/each}<option value="blockquote">{t('Quote','Zitat')}</option></select>{/if}
 {#if formatting}{#each [['bold','Bold selected text','Ausgewählten Text fett formatieren'],['italic','Italic selected text','Ausgewählten Text kursiv formatieren'],['underline','Underline selected text','Ausgewählten Text unterstreichen'],['strikeThrough','Strike through selected text','Ausgewählten Text durchstreichen'],['subscript','Subscript','Tiefgestellt'],['superscript','Superscript','Hochgestellt']] as [cmd,en,de]}<button type="button" class:pressed={marks[cmd]} aria-label={t(en,de)} title={t(en,de)} aria-pressed={!!marks[cmd]} onmousedown={e=>e.preventDefault()} onclick={()=>command(cmd)}><BuilderIcon name={cmd} size={15}/></button>{/each}{/if}
 {#if allowBlocks&&formatting}{#each [['insertUnorderedList','list','Bulleted list','Aufzählung'],['insertOrderedList','numbered','Numbered list','Nummerierte Liste'],['indent','indent','Increase indent','Einzug vergrößern'],['outdent','outdent','Decrease indent','Einzug verkleinern'],['insertHorizontalRule','divider','Insert divider','Trennlinie einfügen']].filter(entry=>divider||entry[0]!=='insertHorizontalRule') as [cmd,icon,en,de]}<button type="button" title={t(en,de)} aria-label={t(en,de)} onmousedown={e=>e.preventDefault()} onclick={()=>command(cmd)}><BuilderIcon name={icon} size={15}/></button>{/each}{/if}
 {#if allowAlignment} {#each ['left','center','right','justify'] as value}<button type="button" title={t('Align ','Ausrichtung: ')+value} aria-label={'Align text '+value} aria-pressed={align===value} class:pressed={align===value} onmousedown={e=>e.preventDefault()} onclick={()=>onalign(value)}><BuilderIcon name={'align-'+value} size={15}/></button>{/each}{/if}
 {#if allowLinks}<button type="button" aria-label={t('Add text link','Textlink hinzufügen')} title={t('Add text link','Textlink hinzufügen')} onmousedown={e=>e.preventDefault()} onclick={()=>{remember();linkOpen=!linkOpen;}}><BuilderIcon name="link" size={15}/></button><button type="button" aria-label={t('Remove text link','Textlink entfernen')} title={t('Remove text link','Textlink entfernen')} onmousedown={e=>e.preventDefault()} onclick={()=>command('unlink')}><BuilderIcon name="unlink" size={15}/></button>{/if}
 <button type="button" title={t('Insert line break','Zeilenumbruch einfügen')} aria-label={t('Insert line break','Zeilenumbruch einfügen')} onmousedown={e=>e.preventDefault()} onclick={()=>{onstart();restore(false);document.execCommand('insertLineBreak');emit();}}><BuilderIcon name="break" size={15}/></button>
 <button type="button" title={t('Special characters','Sonderzeichen')} aria-label={t('Special characters','Sonderzeichen')} aria-expanded={characters} onmousedown={e=>e.preventDefault()} onclick={()=>{remember();characters=!characters;}}><BuilderIcon name="characters" size={15}/></button>
 {#if formatting}<button type="button" aria-label={t('Clear text formatting','Textformatierung entfernen')} title={t('Clear text formatting','Textformatierung entfernen')} onmousedown={e=>e.preventDefault()} onclick={()=>command('removeFormat')}><BuilderIcon name="clear" size={15}/></button>{/if}
 {#if article}<button type="button" title={t('Undo writing change','Textänderung rückgängig machen')} aria-label={t('Undo writing change','Textänderung rückgängig machen')} onmousedown={e=>e.preventDefault()} onclick={()=>command('undo')}><BuilderIcon name="undo" size={15}/></button><button type="button" title={t('Redo writing change','Textänderung wiederholen')} aria-label={t('Redo writing change','Textänderung wiederholen')} onmousedown={e=>e.preventDefault()} onclick={()=>command('redo')}><BuilderIcon name="redo" size={15}/></button>{/if}
 </div>{/if}
 {#if characters}<div class="character-picker" role="group" aria-label={t('Special characters','Sonderzeichen')}>{#each ['©','®','™','€','£','–','—','…','→','✓','Ω','•'] as char}<button type="button" title={t('Insert ','Einfügen: ')+char} aria-label={t('Insert ','Einfügen: ')+char} onmousedown={e=>e.preventDefault()} onclick={()=>symbol(char)}>{char}</button>{/each}</div>{/if}
 {#if linkOpen}<div class="link-fields"><label>{t('Link destination','Linkziel')}<input aria-label="Inline link destination" bind:value={linkUrl} placeholder="https://…"></label><label class="check"><input type="checkbox" bind:checked={linkBlank}>{t('Open in a new tab','In neuem Tab öffnen')}</label>{#if error}<p role="alert">{error}</p>{/if}<button type="button" onclick={applyLink}>{t('Apply link','Link übernehmen')}</button></div>{/if}
 {#if mode==='source'}<div class="text-source-panel"><label>{t('Text HTML','Text-HTML')}<textarea bind:this={sourceInput} data-rich-source aria-label={t('Text HTML','Text-HTML')} aria-invalid={sourceError?'true':undefined} bind:value={sourceText} spellcheck="false" onfocus={onstart} oninput={applySource}></textarea></label>{#if sourceError}<p class="source-error" role="alert">{sourceError}</p>{/if}</div>{/if}
 <div hidden={mode!=='visual'} bind:this={editor} class="rich-input" role="textbox" tabindex="0" aria-label={article?t('Article body','Artikeltext'):t('Block text','Bausteintext')} aria-multiline="true" aria-readonly={readOnly} contenteditable={!readOnly} data-placeholder={article?t('Write your article…','Schreiben Sie Ihren Artikel…'):undefined} onfocus={onstart} oninput={emit} onmouseup={remember} onkeyup={remember} onclick={e=>{if(e.target.closest('a'))e.preventDefault();}} onkeydown={handleEditorKey} onpaste={e=>{if(readOnly)return;e.preventDefault();document.execCommand('insertText',false,e.clipboardData.getData('text/plain'));emit();}}></div>
 {#if !article}<small>{t("Edit here or directly on the page. Select words to format them; without a selection, formatting applies to the whole text block.","Hier oder direkt auf der Seite bearbeiten. Wörter zum Formatieren auswählen; ohne Auswahl wird das ganze Textbaustein formatiert.")}</small>{/if}
</section>
<style>
 .format-tools select{font:12px 'Inter', Arial, sans-serif;max-width:105px;border:1px solid #dddddd;padding:4px;background:#fff;color:#111}.character-picker{display:grid;grid-template-columns:repeat(6,1fr);gap:4px;padding:8px;border:1px solid #dddddd}.character-picker button{font:17px 'Inter', Arial, sans-serif;background:#fff;border:1px solid #dddddd;padding:5px;cursor:pointer}.rich-input :global(p){margin:0 0 1em}.rich-input :global(blockquote){margin:8px 0;padding-left:14px;border-left:2px solid #bbbbbb}.rich-input :global(ul),.rich-input :global(ol){padding-left:22px}
 .rich-text-panel{margin-top:16px}.format-tools{display:flex;flex-wrap:wrap;gap:4px;padding:7px;border:1px solid #111;background:#fff}.format-tools button,.link-fields button{font:13px 'Inter', Arial, sans-serif;min-height:30px;min-width:30px;padding:5px;border:1px solid #ddd;background:#fff;color:#111;cursor:pointer}.format-tools button.pressed{--care-button-surface:#111;--care-button-ink:#fff;background:#111;color:#fff}.rich-input{box-sizing:border-box;min-height:130px;max-height:300px;overflow:auto;padding:12px;border:1px solid #999;border-top:0;background:#fff;color:#111;font:14px/1.5 'Inter', Arial, sans-serif;white-space:pre-wrap;overflow-wrap:anywhere;outline-offset:2px}.rich-input :global(a){color:#111;text-decoration:underline}.rich-input :global(strong),.rich-input :global(b){font-weight:700}.rich-input :global(em),.rich-input :global(i){font-style:italic}.rich-input :global(u){text-decoration:underline}.rich-input :global(s){text-decoration:line-through}.link-fields{padding:10px;border:1px solid #111}.link-fields label{font-size:12px;display:block;margin:6px 0}.link-fields input:not([type=checkbox]){width:100%;box-sizing:border-box;padding:8px}.link-fields .check{display:flex;gap:6px;align-items:center}.rich-text-panel small{display:block;font-size:11px;line-height:1.5;color:#555;margin-top:8px}button:focus-visible,.rich-input:focus-visible{outline:2px solid #111;outline-offset:2px}

 .article-editor{margin:0}
 .article-editor .format-tools{gap:4px;padding:8px 12px;border:0;border-bottom:1px solid var(--care-ui-line,#ddd);background:#fff}
 .article-editor .format-tools button{border:1px solid transparent;background:transparent}
 .article-editor .format-tools button:hover{background:var(--care-ui-hover,#f1f1f1)}
 .article-editor .format-tools button.pressed{--care-button-surface:#171717;--care-button-ink:#fff;background:#171717;color:#fff}
 .article-editor .rich-input{min-height:320px;max-height:none;overflow:visible;padding:20px;border:0;font:15px/1.65 'Inter',Arial,sans-serif}
 .article-editor .rich-input:focus-visible{outline-offset:-2px}
 .article-editor .rich-input{position:relative}
 .article-editor .rich-input:is(:empty,:has(> :global(p:only-child > br[data-empty-paragraph]:only-child)))::before{content:attr(data-placeholder);position:absolute;color:var(--care-ui-muted,#626262);pointer-events:none}
 .article-editor .rich-input :global(img){display:inline-block;max-width:100%;height:auto}
 .article-editor .rich-input :global(figure){margin:12px 0}
 .article-editor .link-fields,.article-editor .character-picker{border:0;border-bottom:1px solid var(--care-ui-line,#ddd)}
 @media(max-width:700px){.article-editor .rich-input{padding:14px;min-height:250px}}
 .text-editor-modes{display:flex;justify-content:flex-end;gap:14px;padding:7px 10px;border:1px solid #aaa;border-bottom:0;background:#fff}.text-editor-modes button{min-height:28px;padding:3px 0;border:0;background:#fff;color:#111;font:12px Inter,Arial,sans-serif;cursor:pointer}.text-editor-modes button[aria-pressed=true]{font-weight:700}.text-source-panel{padding:10px;border:1px solid #aaa;background:#fff}.text-source-panel label{display:grid;gap:6px;color:#555;font-size:11px}.text-source-panel textarea{box-sizing:border-box;width:100%;min-height:190px;padding:10px;border:1px solid #aaa;background:#fff;color:#111;font:12px/1.7 Consolas,monospace;resize:vertical;tab-size:2}.source-error{color:#111;font-size:12px;line-height:1.5;margin:8px 0 0}.rich-input[hidden]{display:none}.article-editor .text-editor-modes{border:0;border-bottom:1px solid #ddd}.article-editor .text-source-panel{border:0;border-bottom:1px solid #ddd}.article-editor .text-source-panel textarea{min-height:320px}
</style>
