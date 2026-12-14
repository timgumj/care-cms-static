<script>
 import TextStyleControls from './TextStyleControls.svelte';
 import {textDefinitions,textLimit,textTagOptions} from './text-definitions.js';
 import {activeDrag,beginDrag,dragKind,installDragFeedback} from './drag-feedback.js';
 import BoxControls from './BoxControls.svelte';
 import {ensureBoxes,newBox} from './box-model.js';
 import {onMount,tick} from 'svelte';
 import {newElement,textStyle,syncSummary} from './text-elements.js';
 let doc=$state(null),token='',role=$state('editor'),published=$state(null),pageId=$state('home'),selected=$state('hero-home'),tab=$state('Content'),view=$state('page'),width=$state('desktop'),selectedSlide=$state(0);
 let status=$state('Loading your workspace…'),error=$state(''),dirty=$state(false),saving=$state(false),publishing=$state(false),ready=$state(false),sequence=0,timer,version=0;
 let library=$state(),patterns=$state(),previewWindow=$state(),libraryFrame=$state(),fieldTitle=$state(),previewing=$state(false);
 let canvasFrame=$state(),previewFrame=$state(),canvasHeight=$state(1200),previewHeight=$state(1200);
 let selectedText=$state('heading'),textArea=$state('body'),boxTarget=$state('text');
 let uiLanguage=$state('en');
 let undo=$state([]),redo=$state([]),before='',inlineSession=null;
 const admin=$derived(role==='admin');
 const page=$derived(doc?.pages.find(item=>item.id===pageId));
 const section=$derived(page?.sections.find(item=>item.id===selected));
 const slide=$derived(section?.type==='slider'?section.slides[Math.min(selectedSlide,section.slides.length-1)]:null);
 const item=$derived(slide||section);
 const textOwner=$derived(textArea==='intro'&&section?.type==='slider'?section:item);
 const textElements=$derived(textOwner?.elements||[]);
 const textElement=$derived(textElements.find(e=>e.id===selectedText)||textElements[0]||null);
 const imageModule=$derived(textElement?.kind==='image'?textElement:textElements.find(e=>e.kind==='image'));
 const buttonModule=$derived(textElement?.kind==='button'?textElement:textElements.find(e=>e.kind==='button'));
 const boxOwner=$derived(boxTarget==='text'?textElement:boxTarget==='section'||boxTarget==='grid'?section:boxTarget==='image'?imageModule:boxTarget==='button'?buttonModule:item);
 const boxKey=$derived(({text:'box',section:'box',grid:'gridBox',content:'contentBox',image:'box',button:'box'})[boxTarget]);
 const clone=value=>JSON.parse(JSON.stringify(value));
 function normalizeFonts(document){
  document.design.font='Inter';
  const normalize=owner=>{for(const element of owner.elements||[])if(element.style&&typeof element.style==='object'&&element.style.family&&element.style.family!=='global')element.style.family='Inter';};
  for(const page of document.pages)for(const section of page.sections){normalize(section);for(const slide of section.slides||[])normalize(slide);}
  return document;
 }
 function sendPreview(frame,editing){if(doc&&frame?.contentWindow)frame.contentWindow.postMessage({type:'care:pilot-state',config:{doc:clone(doc),page:pageId,editing,canDesign:admin,selected,selectedSlide,selectedText:textElement?.id||'',textArea,device:editing?width:'auto'}},location.origin);}
 $effect(()=>{if(doc){JSON.stringify(doc);pageId;selected;selectedSlide;selectedText;textArea;width;sendPreview(canvasFrame,true);if(previewing)sendPreview(previewFrame,false);}});
 async function request(url,options={}){
  const res=await fetch(url,{credentials:'same-origin',...options,headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-Token':token,...options.headers}});
  if(!res.headers.get('content-type')?.includes('application/json'))throw new Error('Your session may have expired. Reload the page and sign in again.');
  const data=await res.json();if(!res.ok)throw new Error(data.error||'This change could not be completed.');return data;
 }
 function remember(){if(!doc)return;finishInline();undo=[...undo.slice(-29),JSON.stringify(doc)];redo=[];}
 function changed(){dirty=true;sequence++;error='';status='Unsaved changes';clearTimeout(timer);timer=setTimeout(()=>save(),900);}
 function inlineChange(change){
  if(!change||!['start','input','end','cancel'].includes(change.phase)||typeof change.text!=='string')return;
  const s=page.sections.find(s=>s.id===change.section);if(!s)return;
  const owner=s.type==='slider'&&change.area!=='intro'?s.slides[change.slide]:s;
  const element=owner?.elements?.find(e=>e.id===change.id);if(!element)return;
  const key=[pageId,s.id,change.slide,change.area,element.id].join(':');
  if(change.phase==='start'){
   if(inlineSession&&inlineSession.key!==key)finishInline();
   selected=s.id;selectedSlide=Number.isInteger(change.slide)?change.slide:0;textArea=change.area==='intro'?'intro':'body';selectedText=element.id;view='page';tab='Content';
   inlineSession={key,before:JSON.stringify(doc),original:element.text,last:element.text,element};return;
  }
  if(!inlineSession||inlineSession.key!==key)return;
  if(['end','cancel'].includes(change.phase)&&element.text!==inlineSession.last){inlineSession=null;return;}
  const text=Array.from(change.text.replace(/\r\n?/g,'\n').replace(/\0/g,'')).slice(0,textLimit()).join('');
  if(element.text!==text){element.text=text;syncSummary(owner);changed();}
  inlineSession.last=element.text;
  if(change.phase==='cancel'){inlineSession=null;return;}
  if(change.phase==='end')finishInline();
 }
 function finishInline(){if(inlineSession&&inlineSession.original!==inlineSession.element.text){undo=[...undo.slice(-29),inlineSession.before];redo=[];}inlineSession=null;}
 function startField(){finishInline();before=JSON.stringify(doc);}
 function finishField(){if(before&&before!==JSON.stringify(doc)){undo=[...undo.slice(-29),before];redo=[];}before='';}
 async function save(){
  if(!dirty||saving||!doc)return;for(const p of doc.pages)for(const s of p.sections){syncSummary(s);for(const sl of s.slides||[])syncSummary(sl);}saving=true;const seq=sequence,snapshot=clone(doc);status='Saving draft…';
  try{const result=await request('/manage/visual-pilot/save/',{method:'POST',body:JSON.stringify({document:snapshot,revision:version})});version=result.document.revision;doc.revision=version;dirty=sequence!==seq;status=dirty?'Saving newer changes…':'Draft saved';}
  catch(e){error=e.message;status='Draft not saved';clearTimeout(timer);}
  finally{saving=false;if(dirty&&!error)timer=setTimeout(()=>save(),150);}
 }
 async function publish(){
  if(publishing)return;finishInline();publishing=true;error='';clearTimeout(timer);
  try{if(saving){status='Finishing draft save…';while(saving)await new Promise(r=>setTimeout(r,70));}if(dirty)await save();if(dirty||error)return;
   status='Publishing both pilot pages…';const result=await request('/manage/visual-pilot/publish/',{method:'POST',body:JSON.stringify({revision:version})});published=result.revision;status='Published · Home and About updated';
  }catch(e){error=e.message;status='Publication unchanged';}finally{publishing=false;}
 }
 async function pick(id,field){
  if(id.startsWith('page:')){pageId=id.slice(5);selected=doc.pages.find(p=>p.id===pageId).sections[0].id;selectedSlide=0;return;}
  if(id==='header'||id==='footer'){if(admin){view='templates';selected=id;}return;}
  if(field?.startsWith('drop:')){try{dropModule(JSON.parse(decodeURIComponent(field.slice(5))),id);}catch{}return;}
  if(field?.startsWith('element:drop:')||field?.startsWith('intro:drop:')){return;}
  if(selected!==id){selectedSlide=0;selectedText='heading';textArea='body';}selected=id;view='page';tab='Content';
  if(field?.startsWith('element:')||field?.startsWith('intro:')){
   const [area,textId,action,payload]=field.split(':');if(action==='drop'){try{dropModule(JSON.parse(decodeURIComponent(payload)),id,textId,area==='intro'?'intro':'body');}catch{}return;}textArea=area==='intro'?'intro':'body';selectedText=textId;await tick();
   if(action==='image'){openLibrary();return;}if(action)textAction(action);else{fieldTitle?.focus();}return;
  }
  if(field==='image'){boxTarget='image';openLibrary();return;}if(field==='button'){boxTarget='button';tab='Spacing';return;}if(field==='title'||field==='slide-title'){await tick();fieldTitle?.focus();fieldTitle?.select();}
 }
 function move(step){if(!admin)return;const index=page.sections.findIndex(s=>s.id===selected),next=index+step;if(next<0||next>=page.sections.length)return;remember();const parts=[...page.sections];[parts[index],parts[next]]=[parts[next],parts[index]];page.sections=parts;changed();}
 function duplicate(){if(!admin)return;remember();const copy=clone(section);copy.id='section-'+crypto.randomUUID().slice(0,8);page.sections.splice(page.sections.findIndex(s=>s.id===selected)+1,0,copy);selected=copy.id;changed();}
 function remove(){if(!admin||page.sections.length<=1)return;remember();page.sections=page.sections.filter(s=>s.id!==selected);selected=page.sections[0].id;changed();}
 function add(type){if(!admin||page.sections.length>=12)return;remember();const image=doc.pages.flatMap(p=>p.sections).flatMap(s=>s.slides||[s]).find(s=>s.image)?.image;
  const content=(title,tag='h2')=>({title,text:'Write a short introduction here.',elements:[newElement(tag,title),newElement('p','Write a short introduction here.')],image,alt:'',button:'Find out more',href:'/pilot-site/about/'});
  const base={id:'section-'+crypto.randomUUID().slice(0,8),type,...content(type==='hero'?'Your new headline.':type==='slider'?'Explore more.':'Your section title.',type==='hero'?'h1':'h2'),layout:{columns:'equal',imageSide:'right',align:'center',spacing:'normal'},animation:'none'};
  if(type==='slider')base.slides=[{id:'slide-one',...content('Your first slide.')},{id:'slide-two',...content('Your second slide.')}];
  page.sections.push(base);ensureBoxes(doc);selected=base.id;selectedSlide=0;selectedText=base.elements[0].id;textArea='body';tab='Content';patterns?.close();changed();}
 function history(from){finishInline();const list=from==='undo'?undo:redo;if(!list.length)return;const current=JSON.stringify(doc),snapshot=JSON.parse(list.at(-1));if(from==='undo'){undo=undo.slice(0,-1);redo=[...redo,current];}else{redo=redo.slice(0,-1);undo=[...undo,current];}snapshot.revision=version;doc=ensureBoxes(snapshot);selected=doc.pages.find(p=>p.id===pageId).sections[0].id;changed();}
 function addSlide(){if(!slide||section.slides.length>=8)return;remember();const next=clone(slide);next.id='slide-'+crypto.randomUUID().slice(0,8);section.slides.push(next);selectedSlide=section.slides.length-1;selectedText='heading';textArea='body';changed();}
 function deleteSlide(){if(section.slides.length<=1)return;remember();section.slides.splice(selectedSlide,1);selectedSlide=Math.max(0,selectedSlide-1);changed();}
 function startDrag(event,payload){if(admin&&payload.kind!=='image')beginDrag(event,payload);}
 function dropEvent(event,sectionId,textId='',area='body'){if(!admin)return;event.preventDefault();event.stopPropagation();try{dropModule({...JSON.parse(event.dataTransfer.getData('application/x-care-module')),targetColumn:textId?(textOwner?.elements.find(e=>e.id===textId)?.column||'content'):'content'},sectionId,textId,area);}catch{}}
 function dropModule(payload,targetId,textId='',area='body',manual=false){
  if(!admin)return;const target=page.sections.find(s=>s.id===targetId);if(!target)return;
  if(payload.kind==='section'){const from=page.sections.findIndex(s=>s.id===payload.id),to=page.sections.indexOf(target);if(from<0||from===to)return;remember();const parts=[...page.sections];parts.splice(to,0,parts.splice(from,1)[0]);page.sections=parts;selected=payload.id;changed();return;}
  if(payload.kind==='pattern'){if(!['hero','split','slider'].includes(payload.type)||page.sections.length>=12)return;add(payload.type);const added=page.sections.pop();page.sections.splice(page.sections.indexOf(target),0,added);changed();return;}
  if(!['text','button'].includes(payload.kind)&&!(manual&&payload.kind==='image'))return;const source=page.sections.find(s=>s.id===payload.section);if(!source)return;
  const sourceOwner=payload.area==='intro'||source.type!=='slider'?source:source.slides[payload.slide];
  const dest=area==='intro'||target.type!=='slider'?target:target.slides[targetId===selected?selectedSlide:0];
  if(!sourceOwner||!dest)return;const from=sourceOwner.elements.findIndex(e=>e.id===payload.id);if(from<0||sourceOwner===dest&&textId===payload.id&&(payload.targetColumn||'content')===(sourceOwner.elements[from].column||'content')||sourceOwner!==dest&&dest.elements.length>=48)return;
  remember();const element=sourceOwner.elements.splice(from,1)[0];element.column=payload.targetColumn||'content';if(dest!==sourceOwner&&dest.elements.some(e=>e.id===element.id))element.id=newElement().id;
  const at=textId?dest.elements.findIndex(e=>e.id===textId):-1;dest.elements.splice(at<0?dest.elements.length:at,0,element);syncSummary(sourceOwner);syncSummary(dest);selected=targetId;selectedText=element.id;textArea=area;tab='Content';changed();
 }
 function openLibrary(){library.showModal();}
 function textAction(action){
  if(!admin||!textElement)return;const index=textElements.findIndex(e=>e.id===textElement.id);remember();
  if(action==='duplicate'&&textElements.length<48){const copy=clone(textElement);copy.id=newElement().id;textOwner.elements.splice(index+1,0,copy);selectedText=copy.id;}
  else if(action==='remove'){textOwner.elements.splice(index,1);selectedText=textOwner.elements[Math.max(0,index-1)]?.id||'';}
  else if(action==='up'||action==='down'){const peers=textElements.filter(e=>(e.column||'content')===(textElement.column||'content')),position=peers.findIndex(e=>e.id===textElement.id),other=peers[position+(action==='up'?-1:1)];if(!other)return;const next=textElements.findIndex(e=>e.id===other.id);const parts=[...textElements];[parts[index],parts[next]]=[parts[next],parts[index]];textOwner.elements=parts;}
  syncSummary(textOwner);changed();
 }
 function addText(tag){if(!admin||!textOwner||textElements.length>=48)return;remember();const added=newElement(tag);textOwner.elements.push(added);selectedText=added.id;syncSummary(textOwner);changed();tick().then(()=>{fieldTitle?.focus();fieldTitle?.select();});}
 function addModule(kind){if(!admin||!textOwner||textElements.length>=48)return;remember();const base={id:kind+'-'+crypto.randomUUID().slice(0,8),kind,column:'content',box:newBox()};
  const added=kind==='image'?{...base,src:imageModule?.src||doc.pages.flatMap(p=>p.sections).flatMap(s=>s.slides||[s]).find(s=>s.image)?.image,alt:''}:{...base,text:'Your button',href:'/pilot-site/about/',style:textStyle()};
  textOwner.elements.push(added);selectedText=added.id;syncSummary(textOwner);changed();if(kind==='image')openLibrary();
 }
 function textChanged(){queueMicrotask(()=>{syncSummary(textOwner);changed();});}
 function resetTextStyle(){if(!admin||!textElement)return;remember();textElement.style=textStyle();changed();}
 onMount(()=>{
  let live=true;const stopDrag=installDragFeedback(payload=>canvasFrame?.contentWindow?.postMessage({type:'care:pilot-drag',payload},location.origin));
  request('/manage/visual-pilot/state/').then(data=>{if(!live)return;uiLanguage=data.language==='de'?'de':'en';doc=ensureBoxes(normalizeFonts(data.document));version=doc.revision;token=data.token;role=data.role;published=data.publishedRevision;ready=true;status='Draft saved';}).catch(e=>{error=e.message;});
  const receive=async event=>{
   if(event.origin===location.origin&&[canvasFrame?.contentWindow,previewFrame?.contentWindow].includes(event.source)){
    if(event.data?.type==='care:pilot-drag'){activeDrag.set(event.data.payload);return;}
    const isCanvas=event.source===canvasFrame?.contentWindow;
    if(event.data?.type==='care:pilot-text'&&isCanvas){inlineChange(event.data.change);return;}
    if(event.data?.type==='care:pilot-ready'){sendPreview(isCanvas?canvasFrame:previewFrame,isCanvas);return;}
    if(event.data?.type==='care:pilot-height'&&Number.isFinite(event.data.height)){const height=Math.max(300,Math.min(20000,event.data.height));if(isCanvas)canvasHeight=height;else previewHeight=height;return;}
    if(event.data?.type==='care:pilot-select'&&isCanvas&&typeof event.data.id==='string'){pick(event.data.id,event.data.field);return;}
   }
   if(event.origin!==location.origin||event.source!==libraryFrame?.contentWindow||event.data?.type!=='care:media-select'||typeof event.data.source!=='string')return;
   try{const files=await request('/manage/media/files/');const image=files.data.find(f=>f.type==='image'&&f.src===event.data.source);if(!image)throw new Error('Choose an available library image.');if(!imageModule)throw new Error('Select or add an image module first.');remember();imageModule.src=image.src;imageModule.alt=image.metadata?.alt_text||'';syncSummary(textOwner);changed();library.close();}catch(e){error=e.message;}
  };
  const leaving=event=>{if(dirty){event.preventDefault();event.returnValue='';}};
  addEventListener('message',receive);addEventListener('beforeunload',leaving);
  return()=>{stopDrag();live=false;clearTimeout(timer);removeEventListener('message',receive);removeEventListener('beforeunload',leaving);};
 });
</script>

<div class="care-studio" data-studio>
 <div class="pilot-note"><span>LOCAL PILOT</span> A separate VITA workspace. Your existing website is unchanged.</div>
 {#if error}<div class="studio-error" role="alert">{error}<button onclick={()=>location.reload()}>Reload workspace</button></div>{/if}
 {#if ready}
 <header class="studio-bar">
  <div class="studio-title"><strong>Visual studio</strong><select aria-label="Page" bind:value={pageId} onchange={()=>{selected=doc.pages.find(p=>p.id===pageId).sections[0].id;selectedSlide=0;}}>{#each doc.pages as p}<option value={p.id}>{p.title}</option>{/each}</select></div>
  <div class="studio-actions"><span role="status" aria-live="polite" data-studio-status>{status}</span><button aria-label="Undo" disabled={!undo.length||publishing} onclick={()=>history('undo')}>↶</button><button aria-label="Redo" disabled={!redo.length||publishing} onclick={()=>history('redo')}>↷</button><button onclick={()=>{previewing=true;previewWindow.showModal();}}>Preview</button><button disabled={saving||publishing||!dirty} onclick={save}>Save draft</button><button class="primary" disabled={publishing} onclick={publish}>{publishing?'Publishing…':'Publish'}</button></div>
 </header>
 <nav class="studio-nav" aria-label="Studio workspace"><button class:active={view==='page'} onclick={()=>view='page'}>Page builder</button>{#if admin}<button class:active={view==='design'} onclick={()=>view='design'}>Global design</button><button class:active={view==='templates'} onclick={()=>view='templates'}>Header & footer</button>{/if}<a href="/pilot-site/" target="_blank" rel="noopener" aria-disabled={!published}>View published pilot ↗</a></nav>
 <div class="studio-grid" class:settings-view={view!=='page'} inert={publishing}>
  {#if view==='page'}
  <aside class="layers"><h2>Page sections</h2><p class="muted">Select to edit. Drag to reorder.</p><div class="shared-row">↗ Header <span>Global</span></div>
   {#each page.sections as s,i}<button draggable={admin} ondragstart={e=>startDrag(e,{kind:'section',id:s.id})} ondragover={e=>{if(admin)e.preventDefault();}} ondrop={e=>dropEvent(e,s.id)} class:active={selected===s.id} onclick={()=>{selected=s.id;selectedSlide=0;selectedText='heading';textArea='body';tab='Content';}}><span class="grip" title="Drag section">⠿</span><span>{s.type==='hero'?'Hero':s.type==='slider'?'Slider':'Image & text'}<small>{s.title}</small></span></button>{/each}
   {#if admin}<details class="drag-patterns"><summary>Drag a new section</summary>{#each [['hero','Hero'],['split','Image & text'],['slider','Slider']] as [type,label]}<button draggable="true" ondragstart={e=>startDrag(e,{kind:'pattern',type})} onclick={()=>add(type)}>⠿ {label} ＋</button>{/each}</details>{/if}
   <div class="shared-row">↗ Footer <span>Global</span></div>
   {#if admin}<button class="add-section" disabled={page.sections.length>=12} onclick={()=>patterns.showModal()}>＋ Add section</button>{/if}
  </aside>
  {/if}
  <div class="canvas-column">
   <div class="canvas-top"><span>{view==='page'?'Website preview':'Shared across both pilot pages'}</span><div class="devices" aria-label="Preview size">{#each ['desktop','tablet','mobile'] as device}<button class:active={width===device} aria-pressed={width===device} onclick={()=>width=device}>{device==='desktop'?'Desktop':device==='tablet'?'Tablet':'Mobile'}</button>{/each}</div></div>
   <div class="canvas-area"><div class="preview-width" class:tablet={width==='tablet'} class:mobile={width==='mobile'}><iframe bind:this={canvasFrame} class="website-frame" title="Editable website preview" src="/assets/studio-pilot/preview.html" style={`height:${canvasHeight}px`} onload={()=>sendPreview(canvasFrame,true)}></iframe></div></div>
  </div>
  <aside class="inspector">
   {#if view==='design'}
    <h2>Global design</h2><p class="context">Changes apply to Home and About. Preview first, then publish both together.</p>
    <h3>Colours</h3>
    {#each [['primary','Primary colour'],['background','Page background'],['text','Text colour']] as [key,label]}<label class="colour-row">{label}<span><input aria-label={label} type="color" bind:value={doc.design[key]} onfocus={startField} oninput={changed} onblur={finishField}><code>{doc.design[key]}</code></span></label>{/each}
    <h3>Typography & spacing</h3><label>Font family<select bind:value={doc.design.font} onfocus={startField} onchange={()=>{changed();finishField();}}><option>Inter</option></select></label>
    <label>Body text · {doc.design.bodySize}px<input aria-label="Body text size" type="range" min="14" max="22" step="1" bind:value={doc.design.bodySize} onfocus={startField} oninput={changed} onblur={finishField}></label>
    <label>Section spacing<select aria-label="Global section spacing" bind:value={doc.design.spacing} onfocus={startField} onchange={()=>{changed();finishField();}}><option value="compact">Compact</option><option value="comfortable">Comfortable</option><option value="spacious">Spacious</option></select></label><p class="context">↗ Shared style: all sections inherit these defaults.</p>
   {:else if view==='templates'}
    <h2>Header & footer</h2><p class="context">One shared header and footer for both pages. No separate copies to keep in sync.</p>
    <label>Website name<input aria-label="Website name" bind:value={doc.site.name} maxlength="300" onfocus={startField} oninput={changed} onblur={finishField}></label>
    <label>Tagline<input bind:value={doc.site.tagline} maxlength="300" onfocus={startField} oninput={changed} onblur={finishField}></label>
    <label>Footer message<textarea aria-label="Footer message" bind:value={doc.site.footer} maxlength="300" onfocus={startField} oninput={changed} onblur={finishField}></textarea></label>
    <div class="template-list"><div>↗ Global header <span>Home · About</span></div><div>↗ Global footer <span>Home · About</span></div></div>
   {:else if section}
    <div class="inspector-title"><h2>{section.type==='hero'?'Hero':section.type==='slider'?'Slider':'Image & text'}</h2><span class="edit-mark">✎</span></div>
    {#if admin}<div class="section-actions"><button aria-label="Move section up" disabled={page.sections[0].id===selected} onclick={()=>move(-1)}>↑</button><button aria-label="Move section down" disabled={page.sections.at(-1).id===selected} onclick={()=>move(1)}>↓</button><button onclick={duplicate} disabled={page.sections.length>=12}>Duplicate section</button><button onclick={remove} disabled={page.sections.length<=1}>Remove section</button></div>{/if}
    <div class="inspector-tabs" aria-label="Section settings">{#each admin?['Content','Layout','Spacing','Style']:['Content'] as name}<button class:active={tab===name} onclick={()=>tab=name}>{name}</button>{/each}</div>
    {#if tab==='Content'||!admin}
     {#if slide}
     <label>Edit slide<select aria-label="Edit slide" bind:value={selectedSlide} onchange={()=>{textArea='body';selectedText='heading';}}>{#each section.slides as s,i}<option value={i}>{i+1}. {s.title}</option>{/each}</select></label>
     {#if admin}<div class="section-actions"><button onclick={addSlide} disabled={section.slides.length>=8}>＋ Add slide</button><button onclick={deleteSlide} disabled={section.slides.length<=1}>Remove slide</button></div>{/if}
     <div class="text-area-switch"><button class:active={textArea==='body'} onclick={()=>{textArea='body';selectedText='heading';}}>Slide text</button><button class:active={textArea==='intro'} onclick={()=>{textArea='intro';selectedText='heading';}}>Slider introduction</button></div>
     {/if}
     <h3 class="element-heading">Modules</h3>{#if admin}<p class="context">Drag text and buttons between positions, columns or sections. Adjust images with their controls. Click text in the page to type.</p>{/if}
     <div class="text-element-list" aria-label="Modules">{#each textElements as element,index (element.id)}<button draggable={admin&&element.kind!=='image'} ondragstart={e=>startDrag(e,{kind:element.kind||'text',section:selected,slide:selectedSlide,area:textArea,id:element.id,column:element.column||'content'})} ondragover={e=>{if(admin)e.preventDefault();}} ondrop={e=>dropEvent(e,selected,element.id,textArea)} class:active={textElement?.id===element.id} aria-pressed={textElement?.id===element.id} onclick={()=>{selectedText=element.id;}}><span>{element.kind==='image'?'IMG':element.kind==='button'?'BTN':element.tag==='p'?'P':element.tag.toUpperCase()}</span><span>{element.kind==='image'?(element.alt||'Image'):element.text||'Empty text'} · {element.column==='media'?'second column':'first column'}</span></button>{/each}</div>
     {#if admin}<div class="add-text-actions"><button onclick={()=>addText('h2')} disabled={textElements.length>=48}>＋ Heading</button><button onclick={()=>addText('p')} disabled={textElements.length>=48}>＋ Paragraph</button><button onclick={()=>addModule('image')} disabled={textElements.length>=48}>＋ Image</button><button onclick={()=>addModule('button')} disabled={textElements.length>=48}>＋ Button</button></div>{/if}
     {#if textElement}
      {#if textElement.kind!=='image'}<label>Text<textarea bind:this={fieldTitle} aria-label="Text content" bind:value={textElement.text} maxlength={textLimit()} rows="4" onfocus={startField} oninput={textChanged} onblur={finishField}></textarea></label>{/if}
      {#if admin}
      <div class="text-element-actions"><button aria-label={textElement.kind?'Duplicate module':'Duplicate text element'} onclick={()=>textAction('duplicate')} disabled={textElements.length>=48}>⧉ Duplicate {textElement.kind?'module':'text'}</button><button aria-label="Move text up" onclick={()=>textAction('up')} disabled={textElements[0]?.id===textElement.id}>↑</button><button aria-label="Move text down" onclick={()=>textAction('down')} disabled={textElements.at(-1)?.id===textElement.id}>↓</button><button aria-label={textElement.kind?'Remove module':'Remove text element'} onclick={()=>textAction('remove')}>×</button><button onclick={()=>{boxTarget='text';tab='Spacing';}}>Spacing & position →</button></div>
      <label>Move module to another section<select aria-label="Move text to section" value="" onchange={e=>{if(e.currentTarget.value)dropModule({kind:textElement.kind||'text',section:selected,slide:selectedSlide,area:textArea,id:textElement.id,column:textElement.column||'content'},e.currentTarget.value,'','body',true);}}><option value="">Choose destination…</option>{#each page.sections.filter(s=>s.id!==selected) as target}<option value={target.id}>{target.type} · {target.title||'Untitled'}</option>{/each}</select></label>
      <label>Column<select aria-label="Module column" bind:value={textElement.column} onfocus={startField} onchange={()=>{if(textElement.column==='media'&&section.layout.columns==='text-only')section.layout.columns='equal';changed();finishField();}}><option value="content">First / content column</option>{#if textArea!=='intro'}<option value="media">Second column</option>{/if}</select></label>
      {#if !textElement.kind}<label>Text type<select aria-label="Text type" bind:value={textElement.tag} onfocus={startField} onchange={()=>{textChanged();finishField();}}>{#each textTagOptions as tag}<option value={tag}>{tag==='p'?textDefinitions.types.paragraph.label[uiLanguage]:textDefinitions.types.heading.label[uiLanguage]+' '+tag.slice(1)+' · '+tag.toUpperCase()}</option>{/each}</select></label>{/if}
      {#if textElement.kind!=='image'}<TextStyleControls bind:style={textElement.style} language={uiLanguage} defaultColour={textElement.tag==='p'?doc.design.text:doc.design.primary} onstart={startField} onchange={changed} onfinish={finishField} onreset={resetTextStyle} ondevice={device=>width=device}/>{/if}
      {/if}
     {:else}<p class="context">Add a heading, paragraph, image or button to this area.</p>{/if}
     {#if imageModule}<button class="image-choice" aria-label="Replace image" onclick={openLibrary}><img src={imageModule.src} alt="Current selection"><span>✎ Replace image</span></button>
     {#if admin}<button class="wide" onclick={()=>{boxTarget='image';tab='Spacing';}}>Image spacing & position →</button>{/if}
     <label>Describe the image<input aria-label="Image description" bind:value={imageModule.alt} maxlength="300" onfocus={startField} oninput={textChanged} onblur={finishField}></label>{/if}
     {#if buttonModule}<details><summary>Button text & link</summary>{#if admin}<button class="wide" onclick={()=>{boxTarget='button';tab='Spacing';}}>Button spacing & position →</button>{/if}<label>Button text<input aria-label="Button text" bind:value={buttonModule.text} maxlength="100" onfocus={startField} oninput={textChanged} onblur={finishField}></label><label>Link destination<input aria-label="Button link" bind:value={buttonModule.href} maxlength="1000" onfocus={startField} oninput={textChanged} onblur={finishField}></label></details>{/if}
    {:else if tab==='Spacing'}
     <h3>Spacing & position</h3><label>Adjust<select aria-label="Spacing target" bind:value={boxTarget}><option value="text">Selected module</option><option value="section">Whole section</option><option value="grid">Column container</option><option value="content">First column</option><option value="image">Image</option><option value="button">Button</option></select></label>
     <div class="devices">{#each ['desktop','tablet','mobile'] as d}<button class:active={width===d} onclick={()=>width=d}>{d}</button>{/each}</div>
     {#if boxOwner}<BoxControls bind:value={boxOwner[boxKey]} device={width} label={boxTarget} grid={boxTarget==='grid'} onstart={startField} onchange={changed} onfinish={finishField}/>{:else}<p>Select a text element in Content first.</p>{/if}
    {:else if tab==='Layout'}
     <p class="context">Choose the arrangement. Mobile columns stack automatically. Use Spacing for margins, padding, widths and the gap between columns.</p>
     <label>Column balance<select aria-label="Column balance" bind:value={section.layout.columns} onfocus={startField} onchange={()=>{changed();finishField();}}><option value="equal">Equal columns</option><option value="wide-text">Wider text</option><option value="wide-image">Wider image</option><option value="text-only">Text only · full width</option></select></label>
     <label>Image position<select aria-label="Image position" bind:value={section.layout.imageSide} onfocus={startField} onchange={()=>{changed();finishField();}}><option value="left">Image on the left</option><option value="right">Image on the right</option></select></label>
     <label>Vertical alignment<select aria-label="Vertical alignment" bind:value={section.layout.align} onfocus={startField} onchange={()=>{changed();finishField();}}><option value="start">Top</option><option value="center">Centre</option><option value="end">Bottom</option></select></label>
     <label>Section spacing<select aria-label="Section spacing" bind:value={section.layout.spacing} onfocus={startField} onchange={()=>{changed();finishField();}}><option value="small">Tight</option><option value="normal">Global default</option><option value="large">Generous</option></select></label>
    {:else}
     <p class="context">↗ Colours and typography follow your global design.</p><button class="wide" onclick={()=>view='design'}>Edit global design →</button>
     <label>Entrance animation<select aria-label="Entrance animation" bind:value={section.animation} onfocus={startField} onchange={()=>{changed();finishField();}}><option value="none">None</option><option value="fade">Fade in</option><option value="rise">Slide up</option></select></label><p class="context">Animation is paused while editing. Use Preview to test it. Reduced-motion preferences are respected.</p>
    {/if}
   {/if}
  </aside>
 </div>
 {/if}
 <dialog bind:this={patterns} class="studio-dialog pattern-dialog"><header><h2>Add a section</h2><button aria-label="Close patterns" onclick={()=>patterns.close()}>×</button></header><div class="pattern-grid">{#each [['hero','Hero','A strong introduction with image and button.'],['split','Image & text','A flexible two-column content section.'],['slider','Slider','A set of slides with images, text and links.']] as [type,label,text]}<button onclick={()=>add(type)}><span class="pattern-picture" class:slider-picture={type==='slider'}><i></i><i></i></span><strong>{label}</strong><span>{text}</span></button>{/each}</div></dialog>
 <dialog bind:this={library} class="studio-dialog media-dialog"><header><h2>Choose or upload an image</h2><button aria-label="Close image library" onclick={()=>library.close()}>×</button></header>{#if ready}<iframe bind:this={libraryFrame} title="Studio image library" src="/manage/library/?picker=1"></iframe>{/if}</dialog>
 <dialog bind:this={previewWindow} onclose={()=>previewing=false} class="studio-dialog preview-dialog"><header><h2>Draft preview · {page?.title||'Home'}</h2><button aria-label="Close preview" onclick={()=>previewWindow.close()}>×</button></header>{#if doc&&previewing}<iframe bind:this={previewFrame} class="website-frame" title="Interactive draft preview" src="/assets/studio-pilot/preview.html" style={`height:${previewHeight}px`} onload={()=>sendPreview(previewFrame,false)}></iframe>{/if}</dialog>
</div>

<style>
 :global(.care-studio-workspace){padding:16px!important}:global(.care-studio-workspace *){box-sizing:border-box}
 .care-studio{font:14px/1.5 'Inter', Arial, sans-serif;color:#111;--studio-accent:#E2F755;background:#fff;border:1px solid #ddd}
 .care-studio button,.care-studio input,.care-studio select,.care-studio textarea{font:inherit;color:inherit;border-radius:0;box-shadow:none}.care-studio button{cursor:pointer;background:#fff;border:1px solid #ccc;padding:8px 11px;display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:36px}.care-studio button:hover{border-color:#111}.care-studio button:disabled{opacity:.42;cursor:default}.care-studio :is(button,input,select,textarea):focus-visible{outline:2px solid #111;outline-offset:2px}.care-studio .primary,.care-studio button.active{background:var(--studio-accent);color:#111;border-color:#111}
 .pilot-note{padding:9px 16px;background:#f5f5f5;color:#555;font-size:12px;border-bottom:1px solid #ddd}.pilot-note span{font-size:10px;letter-spacing:.08em;margin-right:10px;border:1px solid #777;padding:2px 5px;color:#111}
 .studio-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px;border-bottom:1px solid #ddd}.studio-title{display:flex;gap:16px;align-items:center}.studio-title strong{font-size:20px;font-weight:600}.studio-title select{border:1px solid #ccc;padding:7px;min-width:105px;background:white}.studio-actions{display:flex;align-items:center;flex-wrap:wrap;gap:7px}.studio-actions [role=status]{font-size:12px;color:#666;margin-right:8px}.studio-nav{display:flex;align-items:center;gap:6px;flex-wrap:wrap;padding:10px 16px;border-bottom:1px solid #ddd}.studio-nav a{margin-left:auto;color:#111;text-decoration:underline;font-size:12px}
 .studio-grid{display:grid;grid-template-columns:170px minmax(0,1fr) 260px;align-items:stretch}.studio-grid.settings-view{grid-template-columns:minmax(0,1fr) 290px}.layers{padding:16px 10px;border-right:1px solid #ddd;background:#fafafa;min-width:0}.layers h2,.inspector h2{font-size:16px;font-weight:600;margin:0 0 8px}.layers .muted{font-size:12px;color:#666;margin:0 0 18px}.shared-row{padding:12px 8px;color:#555;display:flex;gap:8px;align-items:center;font-size:12px}.shared-row span{margin-left:auto;font-size:10px}.layers>button{width:100%;justify-content:flex-start;text-align:left;margin-bottom:6px;padding:10px 7px}.layers button span:not(.grip){min-width:0}.layers button small{display:block;font-size:11px;font-weight:400;line-height:1.35;overflow-wrap:anywhere;color:#444;margin-top:3px}.layers .grip{color:#777;flex:none}.layers .add-section{background:var(--studio-accent);margin-top:16px}
 .canvas-column{min-width:0;background:#eee}.canvas-top{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:10px 12px;border-bottom:1px solid #ddd;background:#fafafa;font-size:12px;color:#555}.devices{display:flex;gap:4px}.devices button{font-size:11px;padding:5px 8px;min-height:30px;text-transform:capitalize}.canvas-area{padding:16px;min-height:500px}.preview-width{width:100%;max-width:100%;margin:auto;background:#fff;box-shadow:0 2px 12px #0000000a}.preview-width.tablet{max-width:760px}.preview-width.mobile{max-width:390px}
 .website-frame{display:block;width:100%;border:0;background:white;min-height:300px}
 .inspector{padding:16px;border-left:1px solid #ddd;background:#fafafa;min-width:0}.inspector-title{display:flex;align-items:center;justify-content:space-between}.edit-mark{display:grid;place-items:center;background:var(--studio-accent);border:1px solid #111;width:30px;height:30px}.section-actions{display:flex;flex-wrap:wrap;gap:5px;margin:12px 0}.section-actions button{font-size:12px;padding:6px 8px}.inspector-tabs{display:flex;border-bottom:1px solid #ddd;margin:14px -16px 20px}.inspector-tabs button{border:0;border-bottom:2px solid transparent;flex:1;background:transparent}.inspector-tabs button.active{background:#fff;border-bottom-color:#111}
 @media(min-width:721px){.inspector{position:sticky;top:calc(var(--care-toolbar-height,66px) + 8px);align-self:start;max-height:calc(100dvh - 82px);overflow:auto}}
 .inspector label{display:block;font-size:12px;color:#333;font-weight:500;margin:0 0 16px}.inspector :is(input:not([type=color]),textarea,select){display:block;width:100%;min-width:0;margin-top:6px;padding:9px;border:1px solid #ccc;background:#fff;color:#111}.inspector textarea{resize:vertical;min-height:85px;line-height:1.5}.inspector .context{font-size:12px;color:#555;margin:0 0 20px;line-height:1.5}.inspector h3{margin:24px 0 14px;font-size:13px;font-weight:600}.inspector details{border-top:1px solid #ddd;margin-top:18px;padding-top:12px}.inspector summary{cursor:pointer;font-size:12px;margin-bottom:12px}.inspector .image-choice{position:relative;padding:0;width:100%;display:block;margin-bottom:14px}.image-choice img{display:block;width:100%;aspect-ratio:16/9;object-fit:cover}.image-choice span{display:block;padding:8px;background:var(--studio-accent);text-align:left}.inspector .wide{width:100%;margin-bottom:20px}.colour-row>span{display:flex;align-items:center;gap:12px;margin-top:7px}.colour-row input{width:40px;height:36px;border:1px solid #aaa;padding:3px;background:white}.colour-row code{font-size:12px}.template-list{border-top:1px solid #ddd}.template-list div{padding:12px 0;border-bottom:1px solid #ddd;font-size:13px}.template-list span{display:block;font-size:11px;color:#666;margin:4px 0 0 18px}
 .studio-error{padding:12px 16px;border-bottom:1px solid #111111;background:#ffffff;color:#111111;display:flex;justify-content:space-between;align-items:center;gap:12px}.studio-error button{flex:none}
 .studio-dialog{padding:0;border:1px solid #111;color:#111;background:white;max-width:94vw;max-height:92dvh}.studio-dialog::backdrop{background:#0009}.studio-dialog>header{display:flex;justify-content:space-between;align-items:center;gap:20px;padding:16px 20px;border-bottom:1px solid #ddd;background:white;position:sticky;top:0;z-index:3}.studio-dialog h2{margin:0;font-size:18px;font-weight:600}.studio-dialog>header button{background:var(--studio-accent);border-color:#111;font-size:21px;min-width:36px}.pattern-dialog{width:780px}.pattern-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;padding:24px}.pattern-grid>button{display:flex;flex-direction:column;align-items:flex-start;text-align:left;gap:10px;padding:12px;background:#ffffff}.pattern-grid strong{font-weight:600}.pattern-grid>button>span:last-child{font-size:12px;color:#555}.pattern-picture{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:12px;background:var(--studio-accent);width:100%;height:90px;border:1px solid #111}.pattern-picture i{display:block;background:#1112;border:1px solid #1115}.pattern-picture i:first-child{height:60%;align-self:center;background:#1115}.slider-picture{border-bottom:5px solid #111}.media-dialog{width:1250px;height:90dvh}.media-dialog iframe{display:block;width:100%;height:calc(90dvh - 75px);border:0}.preview-dialog{width:1200px}
 @media(min-width:1450px){.studio-grid{grid-template-columns:190px minmax(0,1fr) 290px}}
 @media(max-width:1100px){.studio-grid{grid-template-columns:minmax(0,1fr) 260px}.layers{grid-column:1/-1;display:flex;flex-wrap:wrap;align-items:center;gap:6px;border-bottom:1px solid #ddd}.layers h2,.layers>.muted{display:none}.layers>button{width:auto;margin:0;flex:1;min-width:100px}.layers button small,.shared-row{display:none}.layers .add-section{margin:0;flex:none}.canvas-area{padding:10px}.studio-title strong{font-size:18px}}
 @media(max-width:720px){.studio-grid,.studio-grid.settings-view{display:flex;flex-direction:column}.inspector{border-left:0;border-top:1px solid #ddd}.canvas-area{padding:6px}.canvas-top{justify-content:center}.studio-actions [role=status]{width:100%}.studio-actions{width:100%}.studio-nav a{margin:6px 0 0}.pattern-grid{grid-template-columns:1fr}.studio-dialog{max-width:96vw}.studio-nav{padding:10px}.pilot-note{line-height:1.5}.studio-bar{padding:12px}.layers>button{min-width:90px}.studio-title{width:100%;justify-content:space-between}}

 .inspector .element-heading{margin:8px 0 10px}.text-element-list{display:grid;gap:5px;margin-bottom:10px}.text-element-list button{justify-content:flex-start;text-align:left;min-width:0;padding:7px;gap:8px}.text-element-list button>span:first-child{font-size:11px;flex:none;width:25px;font-weight:600}.text-element-list button>span:last-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;font-size:12px}.add-text-actions,.text-element-actions,.text-area-switch{display:flex;flex-wrap:wrap;gap:5px;margin:10px 0 18px}.add-text-actions button{background:var(--studio-accent);font-size:12px;flex:1}.text-element-actions button{font-size:12px;padding:5px 8px}.inspector .typography-panel{padding-top:14px;margin:18px 0}.typography-panel>summary{font-size:13px;font-weight:600}.responsive-type{padding:0;border:0;margin:0 0 16px}.responsive-type legend{padding:0;font-size:12px;color:#333;font-weight:500;margin-bottom:6px}.responsive-type>div{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}.inspector .responsive-type label{margin:0;text-transform:capitalize;font-size:11px}.responsive-type small{display:block;color:#666;font-size:11px;line-height:1.45;margin-top:8px}.inspector .responsive-type input{padding:8px 5px;text-align:center}.type-pair{display:grid;grid-template-columns:1fr 1fr;gap:10px}.reset-type{font-size:12px!important;width:100%;margin-bottom:8px}.text-area-switch button{font-size:12px;flex:1}
.drag-patterns{margin:12px 0;font-size:12px}.drag-patterns summary{cursor:pointer}.drag-patterns button{display:block;width:100%;margin-top:5px;text-align:left;background:#E2F755}.layers [draggable=true],.text-element-list [draggable=true]{cursor:grab}.layers [draggable=true]:active,.text-element-list [draggable=true]:active{cursor:grabbing}
</style>
