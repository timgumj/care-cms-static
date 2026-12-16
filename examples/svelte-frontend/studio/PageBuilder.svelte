<script>
 import {adminText,adminLabel,adminFieldLabel,adminFieldHelp} from './admin-i18n.js';
 import {finishEditorBoot} from './editor-boot.js';
 import ContentDetail from './ContentDetail.svelte';
 import {detailApplies} from './content-details.js';
 import BuilderIcon from './BuilderIcon.svelte';
 import PermalinkEditor from './PermalinkEditor.svelte';
 import EditorToolbar from './EditorToolbar.svelte';
 import EditorFullscreenButton from './EditorFullscreenButton.svelte';
 import {editorFocus} from './editor-focus.js';
 import WireframeView from './WireframeView.svelte';
 import ContentLibrary from './ContentLibrary.svelte';
 import GlobalStylesPanel from './GlobalStylesPanel.svelte';
 import './builder-workspace.css';
 import {treeIndex,moduleRecord,isContainer,planDrop,commitDrop} from './builder-tree.js';
 import {selectionTrail,layerHint,matchModules} from './builder-navigation.js';
 import {installBuilderCanvas} from './builder-canvas.js';
 import {onMount,tick} from 'svelte';
 import WorkspacePanel from './WorkspacePanel.svelte';
 import BoxControls from './BoxControls.svelte';
 import AdvancedControls from './AdvancedControls.svelte';
 import ImageControls from './ImageControls.svelte';
 import InlineTextEditor from './InlineTextEditor.svelte';
 import TextStyleControls from './TextStyleControls.svelte';
 import {createTextStyle} from './text-definitions.js';
 import {newBox} from './box-model.js';
 let {pageId,initialState=null}=$props();
 let canvasHost=$state(),canvasWidth=$state(1000),eventCanvasHeight=$state(400),bodyAuthoring=$state(false);
 let document=$state(null),sources=$state({}),page=$state(null),caps=$state({}),modules=$state(null),library=$state({}),libraryVersion=$state(1),defaultTemplate=$state(null),token='',language=$state('en');
 let activeSlides=$state({});
 let expanded=$state([]),dragPayload=$state(null),toolPosition=$state(null),fullscreen=$state(true),previewDialog=$state(),previewHtml=$state(''),autosave=$state(false);let exitDialog=$state(),layoutDialog=$state(),layoutName=$state(''),layoutSaving=$state(false),layoutError=$state(''),exitTarget='/manage/';
 let drawer=$state(''),layerSearch=$state(''),panel=$state('settings'),saveMenu=$state(),saveNotice=$state(''),noticeUrl=$state(''),noticeLabel=$state(''),canvasReady=$state(false);
 let workspaceElement=$state(),builderRoot=$state(),workspaceHeight=$state(600),drawerScroller=$state(),inspectorScroller=$state(),preferences=$state({}),workspaceRules=$state({}),moduleAccess=$state({}),mediaAccess=$state(true);
 const feature=key=>workspaceRules[key]!==false&&preferences[key]!==false;
 const moving=$derived((!!caps.design||authoring)&&feature('reorder'));
 const adding=$derived((!!caps.design||authoring)&&feature('modules'));
 const layouts=$derived(feature('layouts'));
 let overview=$state(true);
 let metadataOpen=$state(true),permalinkOrigin=$state(location.origin),pathLocked=$state(false),pathPrefix=$state('/'),autoDraftOriginalPath=$state('');
 let moduleSearch=$state(''),settingSearch=$state(''),locationOpen=$state(false);
 const breadcrumbs=$derived(selectionTrail(document,selected));
 const emptyCanvas=$derived(document&&!records().some(({node})=>node.type==='text'?node.text.trim():['locked','binding'].includes(node.type)||node.tag==='img'||['divider','spacer'].includes(node.module)));
 const moduleChoices=$derived(modules?matchModules(Object.entries(modules.modules).filter(([,value])=>!value.internal).filter(([key])=>canAdd(key)),moduleSearch,language):[]);
 const moduleIcons={heading:'text',paragraph:'text',image:'image',button:'link',section:'section',row:'columns',column:'columns',divider:'divider',spacer:'spacing',posts:'list',slider:'library'};
 const moduleGroups=$derived([
  {id:'content',label:t('Content','Inhalt'),keys:moduleChoices.map(([key])=>key).filter(key=>!['section','row','column','divider','spacer','posts','slider'].includes(key))},
  {id:'layout',label:t('Layout','Layout'),keys:['section','row','column','divider','spacer']},
  {id:'dynamic',label:t('Dynamic content','Dynamische Inhalte'),keys:['posts','slider']},
 ]);
 const patternTypes=$derived({page:t('Page layout','Seitenlayout'),post:t('Post layout','Beitragslayout'),section:t('Section','Abschnitt')});
 const settingChoices=$derived([
  ...((richText||editableText.length&&caps.text||canChangeTextType)?[
   ['content','text',t('Text','Text'),'content heading body inhalt überschrift']
  ]:[]),
  ...(element?.tag==='a'&&(designing||caps.links&&feature('links'))?[
   ['content','link',t('Link','Link'),'url destination button schaltfläche verknüpfung']
  ]:[]),
  ...(element?.tag==='img'&&caps.images?[
   ['content','image',t('Image','Bild'),'replace photo alt bild foto alternativtext']
  ]:[]),
  ...(canAdjustImage?[
   ['content','image-position',t('Image position & crop','Bildposition & Ausschnitt'),'image photo focal point fit bild foto zuschnitt fokus']
  ]:[]),
  ...(chosen&&container(chosen)&&!richText&&feature('navigation')?[
   ['content','elements',t('Elements in this group','Elemente in dieser Gruppe'),'children modules kinder module']
  ]:[]),
  ...(chosen&&arranging?[
   ['content','arrange',t('Arrange & duplicate','Anordnen & duplizieren'),'move up down copy remove verschieben löschen']
  ]:[]),
  ...(slider?[
   ['content','slider',t('Slider content','Slider-Inhalt'),'slide carousel folien karussell']
  ]:[]),
  ...(designing&&element?.module==='posts'?[
   ['content','post-list',t('Post list','Beitragsliste'),'category filter limit kategorie anzahl']
  ]:[]),
  ...(canEditPageDetails?[
   ['content','page-details',detailsLabel,'seo category featured image kategorie beitragsbild']
  ]:[]),
  ...(designing&&element?.type==='element'?[
   ...(container(element)?[['design','layout',t('Layout & alignment','Layout und Ausrichtung'),'grid flex columns spalten raster']]:[]),
   ...(element.style?[['design','typography',t('Typography','Typografie'),'font size text color colour weight line height schrift größe farbe zeilenhöhe']]:[]),
   ...(element.box?[
    ['design','sizing',t('Sizing','Größe'),'width height breite höhe'],
    ['design','spacing',t('Spacing','Abstände'),'margin padding gap abstand außen innen'],
    ['design','background',t('Background','Hintergrund'),'color colour farbe'],
    ['design','border',t('Border','Rahmen'),'radius corner outline ecke kontur'],
    ['design','opacity',t('Opacity','Deckkraft'),'opacity transparenz'],
   ]:[]),
   ['advanced','visibility',t('Device visibility','Gerätesichtbarkeit'),'desktop tablet mobile hidden hide visible ausblenden'],
   ['advanced','attributes',t('Identity & attributes','Kennung und Attribute'),'id class css classes aria label data attributes'],
   ['advanced','css',t('Custom CSS','Eigenes CSS'),'css custom declarations code style'],
   ['advanced','animation',t('Animation','Animation'),'motion entrance bewegung eingang'],
  ]:[]),
 ].filter(([, ,name,words])=>settingSearch.trim()&&settingSearch.trim().toLocaleLowerCase().split(/\s+/).every(word=>(name+' '+words).toLocaleLowerCase().includes(word))));
 async function openSetting(nextTab,key){
  tab=nextTab;
  settingSearch='';
  await tick();
  const group=inspectorScroller?.querySelector('[data-setting-group="'+key+'"]');
  if(!group)return;
  group.open=true;
  group.querySelector('summary')?.focus({preventScroll:true});
  const top=group.getBoundingClientRect().top-inspectorScroller.getBoundingClientRect().top+inspectorScroller.scrollTop;
  inspectorScroller.scrollTop=top;
 }
 function changeTab(next){tab=next;settingSearch='';locationOpen=false;}
 function toggleDrawer(name){drawer=drawer===name?'':name;}
 function layerMatch(node){if(!layerSearch.trim())return true;const q=layerSearch.toLocaleLowerCase().trim();return [label(node),layerHint(node,sources)].join(' ').toLocaleLowerCase().includes(q)||(node.children||[]).some(layerMatch);}
 const compactEditor=()=>window.matchMedia('(max-width: 800px)').matches;
 function closeCompactDrawer(){if(compactEditor())drawer='';}
 function toggleInspector(){
  if(drawer&&compactEditor()){drawer='';panel='settings';}
  else panel=panel==='settings'?'':'settings';
 }
 function selectLayer(key){
  pick(key);
  closeCompactDrawer();
  tick().then(()=>{
   const win=frame?.contentWindow,target=frame?.contentDocument?.querySelector('[data-care-builder-node="'+key+'"]');
   if(!win||!target)return;
   const rect=target.getBoundingClientRect();
   const behavior=window.matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth';
   if(isEvent){
    const offset=frame.getBoundingClientRect().top-canvasHost.getBoundingClientRect().top;
    canvasHost.scrollTo({top:canvasHost.scrollTop+offset+(rect.top+rect.height/2)*scale-canvasHost.clientHeight/2,behavior});
   }else win.scrollTo({top:win.scrollY+rect.top+(rect.height-win.innerHeight)/2,behavior});
  });
 }
 function tabKeys(e){if(!['ArrowLeft','ArrowRight','Home','End'].includes(e.key))return;const buttons=[...e.currentTarget.querySelectorAll('button:not(:disabled)')];const i=buttons.indexOf(e.target);if(i<0)return;e.preventDefault();const next=e.key==='Home'?0:e.key==='End'?buttons.length-1:(i+(e.key==='ArrowRight'?1:-1)+buttons.length)%buttons.length;buttons[next].focus();buttons[next].click();}
 const isEvent=$derived(page?.kind==='article'&&String(page.category||'').startsWith('event-'));
 const fromArticle=new URLSearchParams(location.search).get('from')==='article';
 const backToWriting=$derived(fromArticle&&page?.kind==='article'&&!isEvent&&!page.template);
 let imageDefaults=$state({focusX:50,focusY:50,fit:'cover'});
 let canvasEvents,canvasTools,lastPreview='',previewDeferred=false,autoTimer,editSequence=0,suppressClickUntil=0;

 let selected=$state(''),device=$state('desktop'),tab=$state('content'),status=$state('Loading…'),error=$state(''),dirty=$state(false),busy=$state(false),html=$state(''),frame=$state(),media=$state(),mediaFrame=$state(),mediaTarget=$state(''),patternName=$state(''),patternKind=$state('page'),templateId=$state(null),templateName=$state(''),dragging=$state(''),dropTarget=$state(''),undo=$state([]),redo=$state([]),renderTimer,requestId=0,live=true;
 const t=(en,de)=>adminText(en,de,language);
 const copy=v=>JSON.parse(JSON.stringify(v));
 const id=()=> 'm'+crypto.randomUUID().replaceAll('-','');
 function records(nodes=document?.nodes||[],parent=null,out=[]){for(const node of nodes){out.push({node,parent,list:nodes});records(node.children||[],node,out);}return out;}
 const selectedRecord=$derived(records().find(r=>r.node.id===selected));
 const chosen=$derived(selectedRecord?.node);
 const element=$derived(chosen?.type==='text'?selectedRecord?.parent:chosen);
 const editableText=$derived(chosen?.type==='text'?[chosen]:chosen&&(!container(chosen)||chosen.module==='richtext'||['li','blockquote'].includes(chosen.tag))?records(chosen.children||[]).filter(r=>r.node.type==='text'&&r.node.text.trim()!=='').map(r=>r.node):[]);
 const richText=$derived(caps.design&&feature('formatting')&&caps.text&&element?.type==='element'&&(['h1','h2','h3','h4','h5','h6','p','a','figcaption','summary'].includes(element.tag)||(element.tag==='div'&&element.module==='richtext'))&&!records(element.children||[]).some(r=>r.node.type==='locked'||r.node.tag==='img'||r.node.type==='binding'));
 const canChangeTextType=$derived(caps.design&&feature('formatting')&&element&&['h1','h2','h3','h4','h5','h6','p'].includes(element.tag));
 const canAdjustImage=$derived(element?.tag==='img'&&caps.design&&feature('imageAdjustments'));
 const canEditPageDetails=$derived(!isTemplate&&!page?.globalLayout&&(feature('metadata')||page?.kind==='article'&&caps.images));
 const detailsLabel=$derived(isEvent?t('Featured image','Beitragsbild'):page?.kind==='article'?t('Post details','Beitragsdetails'):t('Page details','Seitendetails'));
 const virtualWidth=$derived(device==='desktop'?Math.max(240,canvasWidth):device==='tablet'?820:390);
 const scale=$derived(Math.min(1,canvasWidth/virtualWidth));
 const designing=$derived(!!caps.design&&feature('design'));
 const authoring=$derived(bodyAuthoring&&!isTemplate);
 const arranging=$derived(moving||adding);
 const isTemplate=$derived(templateId!==null);
 const layoutBody=$derived(page?.layoutSlot==='body');
 const slider=$derived(findSlider());

 function label(node){if(node.module==='richtext')return t('Rich text','Formatierter Text');if(node.type==='text')return node.text.trim().slice(0,35)||t('Whitespace','Leerraum');if(node.type==='binding'){const field=(modules.fieldDefs||[]).find(f=>'field:'+f.key===node.binding);return field?t('Content detail','Inhaltsangabe')+': '+adminFieldLabel(field,language):t('Post field: ','Beitragsfeld: ')+node.binding;}if(node.type==='locked')return t('Custom component · preserved','Eigene Komponente · geschützt')+' ('+node.tag+')';const names={main:t('Page content','Seiteninhalt'),section:t('Section','Abschnitt'),div:t('Content group','Inhaltsgruppe'),article:t('Card / article','Karte / Artikel'),p:t('Paragraph','Absatz'),li:t('List item','Listenpunkt'),ul:t('Bulleted list','Aufzählung'),ol:t('Numbered list','Nummerierte Liste'),blockquote:t('Quote','Zitat'),sup:t('Superscript','Hochgestellt'),sub:t('Subscript','Tiefgestellt'),hr:t('Divider','Trennlinie'),a:t('Link / button','Link / Schaltfläche'),img:t('Image','Bild'),span:t('Inline text','Textfragment'),header:t('Section heading','Abschnittskopf'),footer:t('Section footer','Abschnittsfuß'),h1:'H1',h2:'H2',h3:'H3',h4:'H4',h5:'H5',h6:'H6'};return (node.module?adminLabel(modules.modules[node.module]?.label,language):names[node.tag])||node.tag;}
 async function request(url,body){const res=await fetch(url,{credentials:'same-origin',method:body?'POST':'GET',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-Token':token},...(body?{body:JSON.stringify(body)}:{})});const data=await res.json();if(!res.ok)throw Error(data.error||t('Could not complete this action.','Aktion konnte nicht abgeschlossen werden.'));return data;}
 function snapshot(){undo=[...undo.slice(-29),JSON.stringify({document,fields:fields()})];redo=[];}
 function changed(refresh=true){editSequence++;dirty=true;status=t('Unsaved changes','Ungespeicherte Änderungen');error='';if(refresh){clearTimeout(renderTimer);renderTimer=setTimeout(refreshPreview,300);}queueAutosave();}
 function change(){changed();}
 function findSlider(){if(!document)return null;const index=treeIndex(document);let r=index.byId.get(selected);while(r){if(r.node.module==='slider')return r.node;r=r.parent?index.byId.get(r.parent.id):null;}return null;}
 function sliderIndex(s){return Math.min(activeSlides[s.id]||0,Math.max(0,s.children.length-1));}
 function selectSlide(s,value){activeSlides[s.id]=Number(value);pick(s.children[sliderIndex(s)].id);}
 function addSlide(){if(!designing||!adding||!slider||slider.children.length>=12)return;const template=slider.children[sliderIndex(slider)];if(records([template]).some(r=>customWidget(r.node))){error=t('This slide contains a protected custom widget.','Diese Folie enthält eine geschützte eigene Komponente.');return;}snapshot();const next=cloneNodes([template])[0];slider.children.push(next);activeSlides[slider.id]=slider.children.length-1;pick(next.id);changed();}
 function removeSlide(){if(!designing||!adding||!slider||slider.children.length<=1)return;snapshot();const s=slider;s.children.splice(sliderIndex(s),1);activeSlides[s.id]=Math.max(0,sliderIndex(s)-1);pick(s.children[sliderIndex(s)].id);changed();}
 function syncSliders(){const d=frame?.contentDocument;if(!d||!document)return;const index=treeIndex(document);for(const r of index.records){const s=r.node;if(s.module!=='slider')continue;let current=index.byId.get(selected);while(current?.parent){if(current.parent.id===s.id&&current.node.module==='slide'){activeSlides[s.id]=s.children.findIndex(n=>n.id===current.node.id);break;}current=index.byId.get(current.parent.id);}const root=d.querySelector('[data-care-builder-node="'+s.id+'"]');if(!root)continue;s.children.forEach((slide,i)=>{const node=root.querySelector('[data-care-builder-node="'+slide.id+'"]');if(node)node.hidden=i!==sliderIndex(s);});const status=root.querySelector('[data-care-slider-status]');if(status)status.textContent=(sliderIndex(s)+1)+' / '+s.children.length;}}
 function readImageDefaults(key){const img=frame?.contentDocument?.querySelector('[data-care-builder-node="'+key+'"]');if(!img)return;const style=img.ownerDocument.defaultView.getComputedStyle(img),parts=style.objectPosition.split(' ');imageDefaults={focusX:parts[0]?.endsWith('%')?parseFloat(parts[0]):50,focusY:parts[1]?.endsWith('%')?parseFloat(parts[1]):50,fit:style.objectFit==='contain'?'contain':'cover'};}
 function updateImage(value){if(Object.keys(value).length)element.image=value;else delete element.image;const img=frame?.contentDocument?.querySelector('[data-care-builder-node="'+element.id+'"]');if(img&&(value.focusX!=null||value.focusY!=null))img.style.objectPosition=(value.focusX??imageDefaults.focusX)+'% '+(value.focusY??imageDefaults.focusY)+'%';changed();}
 function pick(key){overview=false;panel='settings';key=moduleRecord(treeIndex(document),key)?.node.id||key;if(selected!==key){tab='content';settingSearch='';locationOpen=false;}selected=key;let rec=records().find(r=>r.node.id===key);while(rec?.parent){if(!expanded.includes(rec.parent.id))expanded=[...expanded,rec.parent.id];rec=records().find(r=>r.node===rec.parent);}const record=records().find(r=>r.node.id===key);const n=record?.node.type==='text'?record.parent:record?.node;if(n?.tag==='img')readImageDefaults(n.id);if(n?.type==='element'){n.props={...n.props};if(designing){n.style??=createTextStyle();n.box??=newBox();for(const d of ['desktop','tablet','mobile'])n.box[d]={...n.box[d]};}}markSelection();}
 function markSelection(){syncSliders();const d=frame?.contentDocument;if(!d)return;d.querySelectorAll('[data-care-builder-selected]').forEach(n=>n.removeAttribute('data-care-builder-selected'));d.querySelector('[data-care-builder-node="'+selected+'"], [data-care-builder-text="'+selected+'"]')?.setAttribute('data-care-builder-selected','');placeToolbar();}
 function setQuery(patch){snapshot();const q={...(element.query||{}),...patch};if(!q.category)delete q.category;if(!q.limit)delete q.limit;if(!q.show?.length)delete q.show;if(!q.where||!Object.keys(q.where).length)delete q.where;if(Object.keys(q).length)element.query=q;else delete element.query;changed();}
 function setWhere(key,value){const w={};if(key&&value!=='')w[key]=value;setQuery({where:w});}
 function toggleShow(key,on){const s=new Set(element.query?.show||[]);if(on)s.add(key);else s.delete(key);setQuery({show:[...s]});}
 function setField(key,value){page.fields={...(page.fields||{}),[key]:value};change();}
 function draftSlug(value){return value.toLowerCase().replaceAll('ä','ae').replaceAll('ö','oe').replaceAll('ü','ue').replaceAll('ß','ss').normalize('NFKD').replace(/\p{Mark}/gu,'').replace(/[^a-z0-9]+/g,'-').slice(0,100).replace(/^-|-$/g,'')||'page';}
 const displayedPath=$derived(page?.autoDraft&&page.path===autoDraftOriginalPath?pathPrefix+draftSlug(page.title)+'/':page?.path||'/');
 function fields(){return Object.fromEntries(['title','seoTitle','description','category','featuredImage','featuredAlt','path','fields'].filter(k=>page[k]!==undefined).map(k=>[k,page[k]]));}
 function canvasTyping(){const d=frame?.contentDocument;return !!(d?.hasFocus()&&d.activeElement?.isContentEditable);}
 async function refreshPreview(){
  if(!document||!live)return;
  if(dragPayload||canvasTyping()||canvasTools?.isInteracting?.()){previewDeferred=true;return;}
  previewDeferred=false;const seq=++requestId,sequence=editSequence;
  try{
   const result=await request('/manage/builder/'+pageId+'/preview/',{document:copy(document),fields:fields(),template:isTemplate});
   if(seq!==requestId||sequence!==editSequence||!live)return;
   if(dragPayload||canvasTyping()||canvasTools?.isInteracting?.()){previewDeferred=true;return;}
   const next=result.html.replace(/<html\b/,'<html data-care-canvas-document="1" style="visibility:hidden"');
   if(lastPreview===result.html)return;
   const d=frame?.contentDocument;
   if(canvasReady&&d?.documentElement.hasAttribute('data-care-canvas-document')){
    // Keep the frame, viewport and inspector steady while applying the rendered changes.
    const parsed=new DOMParser().parseFromString(result.html,'text/html');
    canvasEvents?.abort();canvasTools?.destroy();canvasTools=null;
    d.head.querySelectorAll('style').forEach(n=>n.remove());
    for(const style of parsed.head.querySelectorAll('style'))d.head.append(d.importNode(style,true));
    for(const link of parsed.head.querySelectorAll('link[rel=stylesheet]'))if(![...d.head.querySelectorAll('link[rel=stylesheet]')].some(n=>n.getAttribute('href')===link.getAttribute('href')))d.head.append(d.importNode(link,true));
    d.title=parsed.title;d.body.className=parsed.body.className;
    d.body.replaceChildren(...[...parsed.body.childNodes].map(n=>d.importNode(n,true)));
    lastPreview=result.html;wireCanvas();return;
   }
   await new Promise(resolve=>{let done=false;const complete=()=>{if(done)return;done=true;frame?.removeEventListener('load',complete);clearTimeout(timeout);resolve();};const timeout=setTimeout(complete,5000);frame?.addEventListener('load',complete,{once:true});html=next;});if(seq===requestId)lastPreview=result.html;
  }catch(e){if(seq===requestId){error=e.message;finishEditorBoot();}}
 }

 async function save(publish=false,notify=true){if(busy)return;const invalid=builderRoot?.querySelector('[data-rich-source]:invalid');if(invalid){invalid.reportValidity();return false;}const sequence=editSequence,snapshotDocument=copy(document),snapshotFields=fields();clearTimeout(autoTimer);busy=true;error='';clearTimeout(renderTimer);try{if(isTemplate){const data=await request('/manage/builder-library/',{operation:'save',version:libraryVersion,id:templateId,name:templateName,kind:'template',pageId,document:snapshotDocument,publish});libraryVersion=data.version;library=data.library;templateId=data.id;}else{const data=await request('/manage/builder/'+pageId+'/save/',{document:snapshotDocument,fields:snapshotFields,version:page.version,publish});page=sequence===editSequence?data.page:{...page,version:data.page.version};}
 dirty=sequence!==editSequence;await refreshPreview();status=dirty?t('Newer changes are still unsaved','Neuere Änderungen sind noch ungespeichert'):publish?t('Published','Veröffentlicht'):t('Draft saved','Entwurf gespeichert');if(notify){saveNotice=publish?t('Changes published','Änderungen veröffentlicht'):t('Draft saved','Entwurf gespeichert');noticeUrl='/manage/content-view/'+pageId+'/?saved='+page.version;noticeLabel=t('Open saved changes in a new tab','Gespeicherte Änderungen in neuem Tab öffnen');}return !dirty;}catch(e){error=e.message;return false;}finally{busy=false;if(dirty&&!error)queueAutosave();}}
 function queueAutosave(){clearTimeout(autoTimer);if(autosave&&dirty&&!error&&!exitDialog?.open)autoTimer=setTimeout(()=>busy||dragPayload?queueAutosave():save(false,false),1200);}
 function setAutosave(value){autosave=value;try{localStorage.setItem('care-builder-autosave',value?'1':'0');}catch{}queueAutosave();}
 function container(n){return isContainer(n);}
 function insert(node){const target=chosen?.module==='slider'?chosen.children[sliderIndex(chosen)]:chosen;const spot=target?{target:target.id,position:container(target)?'inside':'after'}:{target:'',position:'inside'};const plan=planDrop(document,{kind:'module'},spot,[node]);if(!plan)return;commitDrop(plan,[node]);pick(node.id);changed();}
 function makeModule(type){const d=modules.modules[type];if(!d)return null;const n={id:id(),type:'element',module:type,tag:d.tag,props:{},children:[],style:createTextStyle(),box:newBox()};if(d.text)n.children=[{id:id(),type:'text',text:d.text}];if(type==='image')n.props={src:'/assets/starters/team.webp',alt:''};if(type==='button')n.props.href='/';if(type==='spacer')n.box.desktop.minHeight=40;if(type==='slider'){const content=library['builtin-hero'];n.children=Array.from({length:2},()=>({id:id(),type:'element',module:'slide',tag:'div',props:{},children:cloneNodes(content.document.nodes)}));}if(type==='row'){n.columns=2;n.box.desktop.gap=24;n.children=Array.from({length:2},()=>({id:id(),type:'element',module:'column',tag:'div',props:{},children:[]}));}return n;}
 function allowedModules(nodes){return nodes.every(node=>{const type=node.module??({p:'paragraph',img:'image',hr:'divider',section:'section'}[node.tag]||(/^h[1-6]$/.test(node.tag||'')?'heading':''));return moduleAccess[type]!==false&&allowedModules(node.children||[]);});}
 function canAdd(type){return adding&&moduleAccess[type]!==false&&(type!=='slider'||allowedModules(library['builtin-hero']?.document.nodes||[]))&&!!modules?.modules[type]&&(designing||['heading','paragraph','image','button','divider'].includes(type))&&(designing||(type==='image'?caps.images:type==='button'?caps.text&&caps.links:caps.text));}
 function add(type){if(performance.now()<suppressClickUntil||!canAdd(type))return;snapshot();insert(makeModule(type));closeCompactDrawer();}
 function addBinding(binding){if(performance.now()<suppressClickUntil)return;if(!designing||!(isTemplate||layoutBody||binding.startsWith('field:')))return;snapshot();insert({id:id(),type:'binding',binding});}
 function cloneNodes(nodes){const values=copy(nodes),ids=new Map();const walk=ns=>{for(const n of ns){n.id=id();if(n.props?.id)ids.set(n.props.id,n.props.id+'-'+n.id.slice(0,8));walk(n.children||[]);}};walk(values);const update=ns=>{for(const n of ns){if(n.source){const source=sources[n.source];if(source?.attrs?.id){const old=source.attrs.id;const next=old+'-'+n.id.slice(0,8);ids.set(old,next);n.props={...n.props,id:next};}}if(n.props?.id&&ids.has(n.props.id))n.props.id=ids.get(n.props.id);update(n.children||[]);}};update(values);const links=ns=>{for(const n of ns){const href=n.props?.href??sources[n.source]?.attrs?.href;if(href?.startsWith('#')&&ids.has(href.slice(1))){n.props??={};n.props.href='#'+ids.get(href.slice(1));}links(n.children||[]);}};links(values);return values;}
 function customWidget(n){return n.type==='locked'&&!(n.tag==='svg'&&!/\bid\s*=|url\s*\(\s*#|(?:href|xlink:href)\s*=\s*["']#/i.test(sources[n.source]?.html||''));}
 function duplicate(){if(!adding||!chosen||page?.globalLayout&&document.nodes[0]?.id===chosen.id||!allowedModules([chosen]))return;if(chosen.module==='slide'&&selectedRecord.parent?.children.length>=12){error=t('Use up to twelve slides.','Bis zu zwölf Folien möglich.');return;}if(records([chosen]).some(r=>customWidget(r.node))){error=t('Custom widgets cannot be duplicated safely. Duplicate their surrounding page as a whole-page pattern instead.','Eigene Komponenten nicht duplizieren. Stattdessen die vollständige Seite als Muster verwenden.');return;}snapshot();const n=cloneNodes([chosen])[0];selectedRecord.list.splice(selectedRecord.list.indexOf(chosen)+1,0,n);pick(n.id);changed();}
 async function remove(){if(!adding||!chosen||page?.globalLayout&&document.nodes[0]?.id===chosen.id)return;if(chosen.module==='slide'&&selectedRecord.parent?.module==='slider'&&selectedRecord.parent.children.length<=1){error=t('Keep at least one slide.','Mindestens eine Folie behalten.');return;}if(!await globalThis.CareConfirm(t("Remove this block and its contents?","Diesen Baustein und seinen Inhalt entfernen?")))return;snapshot();selectedRecord.list.splice(selectedRecord.list.indexOf(chosen),1);selected='';changed();}
 function move(step){if(!moving||!selectedRecord)return;const list=selectedRecord.list,i=list.indexOf(chosen),to=i+step;if(to<0||to>=list.length)return;snapshot();list.splice(i,1);list.splice(to,0,chosen);changed();}
 function allowedDrag(payload,index=treeIndex(document)){if(!moving||!payload)return false;if(payload.kind==='move'){const n=moduleRecord(index,payload.id)?.node;return !!n&&!(page?.globalLayout&&document.nodes[0]?.id===n.id)&&n.tag!=='img'&&n.tag!=='main'&&n.type!=='locked';}if(payload.kind==='module')return payload.type!=='image'&&canAdd(payload.type);if(payload.kind==='pattern')return designing&&library[payload.id]?.kind==='section'&&allowedModules(library[payload.id].document.nodes);return payload.kind==='binding'&&designing&&(isTemplate||layoutBody||payload.binding.startsWith('field:'))&&modules.bindings.includes(payload.binding);}
 function rootsFor(payload){if(payload.kind==='pattern')return library[payload.id]?.document.nodes||[];if(payload.kind==='module')return [{tag:modules.modules[payload.type]?.tag}];return [];}
 function validDrop(spot,index){return allowedDrag(dragPayload,index)&&planDrop(document,dragPayload,spot,rootsFor(dragPayload),index);}
 function startDrag(event,payload){if(payload.kind==='move')payload={...payload,id:moduleRecord(treeIndex(document),payload.id)?.node.id};if(!allowedDrag(payload)){event.preventDefault();return;}event.stopPropagation();clearTimeout(renderTimer);dragPayload=payload;dragging=payload.id||'new-'+(payload.type||payload.binding||payload.kind);event.dataTransfer.clearData();event.dataTransfer.setData('application/x-care-builder',JSON.stringify(payload));event.dataTransfer.setData('text/plain',JSON.stringify(payload));event.dataTransfer.effectAllowed=payload.kind==='move'?'move':'copy';canvasTools?.refresh();}
 function endDrag(){const active=frame?.contentDocument?.activeElement;if(active?.closest('[data-builder-module-tools]'))active.blur();frame?.contentWindow?.scrollTo(0,Number(frame?.dataset.scroll||0));if(dragPayload)suppressClickUntil=performance.now()+250;dragPayload=null;dragging='';dropTarget='';canvasTools?.hideModuleTools?.();canvasTools?.refresh();if(previewDeferred){previewDeferred=false;clearTimeout(renderTimer);renderTimer=setTimeout(refreshPreview,0);}}
 function performDrop(spot){const payload=dragPayload;if(!allowedDrag(payload)){endDrag();return;}const plan=planDrop(document,payload,spot,rootsFor(payload));if(!plan){endDrag();return;}let nodes=[];if(payload.kind==='pattern'){const pattern=library[payload.id];if(records(pattern.document.nodes).some(r=>customWidget(r.node)&&records().some(current=>current.node.source===r.node.source))){error=t('This custom widget already exists on the page.','Diese eigene Komponente ist bereits auf der Seite vorhanden.');endDrag();return;}sources={...sources,...pattern.sources};nodes=cloneNodes(pattern.document.nodes);}else if(payload.kind==='module')nodes=[makeModule(payload.type)];else if(payload.kind==='binding')nodes=[{id:id(),type:'binding',binding:payload.binding}];snapshot();const inserted=commitDrop(plan,nodes);if(plan.parent&&!expanded.includes(plan.parent.id))expanded=[...expanded,plan.parent.id];endDrag();if(inserted[0])pick(inserted[0].id);changed();}
 function drop(before,inside=false){performDrop({target:before,position:inside?'inside':'before'});}
 function moveInto(target){if(!moving||!chosen||!target)return;const destination=records().find(r=>r.node.id===target);if(!destination||!container(destination.node)||target===chosen.id||records(chosen.children||[]).some(r=>r.node.id===target))return;snapshot();const n=chosen;selectedRecord.list.splice(selectedRecord.list.indexOf(n),1);destination.node.children.push(n);expanded=[...expanded,target];changed();}
 function history(direction){const stack=direction==='undo'?undo:redo;if(!stack.length)return;const previous=stack.at(-1),now=JSON.stringify({document,fields:fields()});if(direction==='undo'){undo=undo.slice(0,-1);redo=[...redo,now];}else{redo=redo.slice(0,-1);undo=[...undo,now];}const state=JSON.parse(previous);document=state.document;page={...page,...state.fields};selected='';changed();}
 function updateRichText(nodes){const blockTags=new Set(['p','div','ul','ol','li','blockquote','h1','h2','h3','h4','h5','h6','hr']);if(nodes.some(n=>n.type==='element'&&blockTags.has(n.tag))&&element.tag!=='div'){element.tag='div';element.module='richtext';}element.children=nodes;changed();}
 function textAlign(value){snapshot();element.style??=createTextStyle();element.style.align=value;changed();}
 function prop(key,value){if(!element||element.type!=='element')return;snapshot();element.props??={};element.props[key]=value;changed();}
 function currentProp(key){return element?.props?.[key]??sources[element?.source]?.attrs?.[key]??'';}
 function layoutValue(key){return element?.layout?.[device]?.[key]??'';}
 function setLayout(key,value){if(!designing||!element)return;snapshot();element.layout??={};element.layout[device]={...element.layout[device],[key]:value===''?null:key==='columns'?Number(value):value};changed();}
 $effect(()=>{
  if(!canvasHost||!workspaceElement)return;
  const observer=new ResizeObserver(()=>{
   canvasWidth=Math.max(1,canvasHost.clientWidth);
   workspaceHeight=Math.max(1,workspaceElement.clientHeight);
  });
  observer.observe(canvasHost);
  observer.observe(workspaceElement);
  return()=>observer.disconnect();
 });
 $effect(()=>{scale;selected;if(frame)tick().then(()=>{if(live){placeToolbar();canvasTools?.refresh();}});});
 function chooseImage(target='module'){if(!mediaAccess)return;mediaTarget=target;media.showModal();}
 function wireCanvas(){const d=frame?.contentDocument;if(!d||!d.documentElement.hasAttribute('data-care-canvas-document'))return;canvasEvents?.abort();canvasEvents=new frame.contentWindow.AbortController();const listen=(target,type,fn)=>target.addEventListener(type,fn,{signal:canvasEvents.signal});
  let scrollStyle=d.querySelector('[data-care-editor-scrollbars]');if(!scrollStyle){scrollStyle=d.createElement('style');scrollStyle.dataset.careEditorScrollbars='';scrollStyle.textContent='html,body,*{scrollbar-width:none!important}html::-webkit-scrollbar,body::-webkit-scrollbar,*::-webkit-scrollbar{display:none!important;width:0!important;height:0!important}';d.head.append(scrollStyle);}
 if(isEvent){
  // One central scrollbar covers the description canvas and event metadata together.
  const measure=()=>{const height=Math.max(240,Math.ceil(d.body.getBoundingClientRect().height));if(Math.abs(eventCanvasHeight-height)>1)eventCanvasHeight=height;};
  const observer=new frame.contentWindow.ResizeObserver(measure);observer.observe(d.body);canvasEvents.signal.addEventListener('abort',()=>observer.disconnect(),{once:true});
  d.documentElement.style.overflow='hidden';measure();
 }
 syncSliders();for(const root of d.querySelectorAll('[data-care-builder-slider]')){const record=records().find(r=>r.node.id===root.dataset.careBuilderNode);if(!record)continue;for(const [selector,step] of [['[data-care-slider-prev]',-1],['[data-care-slider-next]',1]]){const control=root.querySelector(selector);if(control)listen(control,'click',e=>{e.preventDefault();e.stopPropagation();selectSlide(record.node,(sliderIndex(record.node)+step+record.node.children.length)%record.node.children.length);});}}for(const details of d.querySelectorAll('details[data-care-builder-node]'))details.open=true;markSelection();const win=frame.contentWindow;const scroll=Number(frame.dataset.scroll||0);win.scrollTo(0,scroll);listen(win,'scroll',()=>{frame.dataset.scroll=String(win.scrollY);});
  listen(d,'click',e=>{if(e.target.closest('a,button,summary'))e.preventDefault();const node=e.target.closest('[data-care-builder-text], [data-care-builder-node]');if(!node)return;let key=node.dataset.careBuilderText||node.dataset.careBuilderNode;const record=records().find(r=>r.node.id===key);if(container(record?.node)){const images=[...node.querySelectorAll('img[data-care-builder-node]')];const image=images.find(img=>{const r=img.getBoundingClientRect();return e.clientX>=r.left&&e.clientX<=r.right&&e.clientY>=r.top&&e.clientY<=r.bottom;});if(image)key=image.dataset.careBuilderNode;}pick(key);});
  listen(d,'keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'&&!e.altKey){e.preventDefault();if(!busy)save(false);}});listen(d,'submit',e=>e.preventDefault());d.querySelectorAll('img,a').forEach(node=>node.draggable=false);listen(d,'drop',e=>{if(dragPayload)return;e.preventDefault();if(caps.text&&e.target.closest('[contenteditable=true]'))d.execCommand('insertText',false,e.dataTransfer?.getData('text/plain')||'');});
  for(const span of d.querySelectorAll('[data-care-builder-text]')){span.contentEditable=caps.text?'true':'false';span.style.whiteSpace='pre-wrap';if(!caps.text)continue;span.contentEditable='true';let original=span.textContent;listen(span,'focus',()=>{original=span.textContent;snapshot();});listen(span,'keydown',e=>{if(e.key==='Escape'){e.preventDefault();e.stopPropagation();const n=records().find(r=>r.node.id===span.dataset.careBuilderText)?.node;if(n){n.text=original;span.textContent=original;changed(false);}span.blur();}else if(e.key==='Enter'&&(e.ctrlKey||e.metaKey)){e.preventDefault();span.blur();}});listen(span,'input',()=>{const n=records().find(r=>r.node.id===span.dataset.careBuilderText)?.node;if(n){n.text=span.innerText;changed(false);placeToolbar();}});listen(span,'blur',()=>refreshPreview());listen(span,'paste',e=>{e.preventDefault();d.execCommand('insertText',false,e.clipboardData.getData('text/plain'));});}
  d.querySelectorAll('[data-care-builder-node]').forEach(node=>node.draggable=false);if(moving){const index=treeIndex(document);for(const node of d.querySelectorAll('[data-care-builder-node]')){const record=moduleRecord(index,node.dataset.careBuilderNode);if(!record||record.node.tag==='img'||record.node.tag==='main'||record.node.type==='locked')continue;node.draggable=true;listen(node,'dragstart',e=>{if(e.target.closest('[contenteditable=true]')){e.preventDefault();return;}startDrag(e,{kind:'move',id:record.node.id});});}}
  if(element?.tag==='img')readImageDefaults(element.id);
  canvasTools?.destroy();canvasTools=installBuilderCanvas(d,{payload:()=>dragPayload,index:()=>treeIndex(document),valid:validDrop,drop:performDrop,end:endDrag,container,label,t,canArrange:()=>moving,canModules:()=>adding,showTools:()=>feature('moduleTools'),scale:()=>scale,position:placeToolbar,selected:()=>selected,permissions:()=>({...caps,images:caps.images&&mediaAccess,design:designing}),action:moduleAction,start:startDrag,selectedLabel:selectedToolLabel,idle:()=>{if(previewDeferred){previewDeferred=false;clearTimeout(renderTimer);renderTimer=setTimeout(refreshPreview,0);}},escape:()=>fullscreen=false});placeToolbar();d.documentElement.style.visibility='visible';canvasReady=true;if(page?.globalLayout&&page.layoutSlot==='footer'&&!lastPreview)d.querySelector('[data-care-builder-node="'+document.nodes[0]?.id+'"]')?.scrollIntoView({block:'start'});finishEditorBoot();}
 function placeToolbar(){canvasTools?.positionModuleTools?.();}
 function moduleAction(key,action){if(busy)return;pick(key);if(action==='duplicate')duplicate();else if(action==='up')move(-1);else if(action==='down')move(1);else if(action==='remove')remove();else if(action==='edit')editSelectedText();else if(action==='image')chooseImage();else if(action==='spacing')openSetting('design','spacing');else if(action==='parent'&&selectedRecord?.parent)selectLayer(selectedRecord.parent.id);}
 function selectedToolLabel(action){return ({drag:'Drag selected module',duplicate:'Duplicate selected module',edit:'Edit selected text',image:'Replace selected image',up:'Move selected module up',down:'Move selected module down',remove:'Remove selected module',spacing:'Selected module spacing',select:'Select protected component'})[action];}
 function exitEditor(){if(busy)return;exitTarget=page?.globalLayout?'/manage/site-layouts/?layout_locale='+encodeURIComponent(page.locale):backToWriting?'/manage/edit/'+pageId+'/':'/manage/';if(dirty){clearTimeout(autoTimer);exitDialog.showModal();}else location.assign(exitTarget);}
 async function saveAndExit(){if(await save(false)){dirty=false;location.assign(exitTarget);}}
 function leaveWithoutSaving(){clearTimeout(autoTimer);clearTimeout(renderTimer);dirty=false;location.assign(exitTarget);}
 function openLayoutDialog(){if(!layouts)return;layoutName=page.title;layoutError='';layoutDialog.showModal();}
 async function savePageLayout(){if(layoutSaving||!layoutName.trim())return;layoutSaving=true;layoutError='';try{const result=await request('/manage/builder-library/',{operation:'save',version:libraryVersion,name:layoutName,kind:page.kind==='article'?'post':'page',pageId,document:copy(document)});library=result.library;libraryVersion=result.version;layoutDialog.close();status=dirty?t('Layout saved · page still has unsaved changes','Layout gespeichert · Seite hat noch ungespeicherte Änderungen'):t('Reusable page layout saved','Wiederverwendbares Seitenlayout gespeichert');}catch(e){layoutError=e.message;}finally{layoutSaving=false;}}
 function editSelectedText(){const d=frame?.contentDocument,root=d?.querySelector('[data-care-builder-node="'+selected+'"]'),target=root?.querySelector('[contenteditable=true]');if(!target)return;target.focus();const range=d.createRange();range.selectNodeContents(target);range.collapse(false);const selection=d.defaultView.getSelection();selection.removeAllRanges();selection.addRange(range);}
 async function openPreview(){try{const result=await request('/manage/builder/'+pageId+'/preview/',{document:copy(document),fields:fields(),template:isTemplate,readOnly:true});previewHtml=result.html;previewDialog.showModal();}catch(e){error=e.message;}}
 async function savePattern(sectionOnly=false){if(!layouts||!designing||!patternName.trim())return;try{const reusable=chosen?.type==='text'?selectedRecord.parent:chosen;const doc=sectionOnly?{version:1,nodes:[copy(reusable)]}:copy(document);if(sectionOnly&&!chosen)throw Error(t('Select a section first.','Zuerst einen Abschnitt auswählen.'));const data=await request('/manage/builder-library/',{operation:'save',version:libraryVersion,name:patternName,kind:sectionOnly?'section':patternKind,pageId,document:doc});library=data.library;libraryVersion=data.version;patternName='';status=t('Content saved to the library','Inhalt in der Bibliothek gespeichert');}catch(e){error=e.message;}}
 async function applyPattern(pattern){if(performance.now()<suppressClickUntil)return;if(!layouts||!adding||!caps.design||!allowedModules(pattern.document.nodes))return;if(pattern.kind==='section'&&records(pattern.document.nodes).some(r=>customWidget(r.node)&&records().some(current=>current.node.source===r.node.source))){error=t('This pattern contains a custom widget that already exists on this page. Add it on a separate page instead.','Dieses Muster enthält eine eigene Komponente, die bereits auf dieser Seite vorhanden ist. Auf einer anderen Seite verwenden.');return;}if(pattern.kind!=='section'&&!await globalThis.CareConfirm(t('Replace this draft with an independent copy of the pattern? Your current draft stays in undo.','Diesen Entwurf durch eine unabhängige Kopie des Musters ersetzen? Der aktuelle Entwurf bleibt rückgängig machbar.')))return;snapshot();sources={...sources,...pattern.sources};const nodes=cloneNodes(pattern.document.nodes);if(pattern.kind==='section'){for(const n of nodes)insert(n);}else document={version:1,nodes};selected='';changed();closeCompactDrawer();}
 async function leaveTemplate(){if(busy)return;if(dirty&&!await globalThis.CareConfirm(t('Discard unsaved template changes?','Ungespeicherte Vorlagenänderungen verwerfen?')))return;location.href='/manage/builder/'+pageId+'/';}
 async function editTemplate(pattern=null){if(busy)return;if(!layouts||!designing||!caps.shared)return;if(dirty&&!await globalThis.CareConfirm(t('Discard unsaved page changes before editing the shared template?','Ungespeicherte Seitenänderungen vor dem Bearbeiten der gemeinsamen Vorlage verwerfen?')))return;overview=false;templateId=pattern?.id||'';templateName=pattern?.name||t('Standard blog layout','Standard-Bloglayout');sources={...sources,...(pattern?.sources||{})};document=pattern?copy(pattern.document):{version:1,nodes:[{id:id(),type:'element',tag:'h1',props:{},children:[{id:id(),type:'binding',binding:'title'}]},{id:id(),type:'element',tag:'p',props:{},children:[{id:id(),type:'binding',binding:'date'}]},{id:id(),type:'binding',binding:'featuredImage'},{id:id(),type:'binding',binding:'content'}]};undo=[];redo=[];selected='';dirty=!pattern;tab='content';panel='settings';closeCompactDrawer();refreshPreview();}
 async function libraryAction(operation,pattern){if(dirty){error=t('Save or discard the current draft first.','Zuerst den aktuellen Entwurf speichern oder verwerfen.');return;}if(operation==='default'&&!await globalThis.CareConfirm(t('Apply this published blog design to all compatible published articles? Article content will stay independent.','Dieses veröffentlichte Blogdesign auf alle kompatiblen veröffentlichten Artikel anwenden? Beitragsinhalte bleiben unabhängig.')))return;if(operation==='delete'&&!await globalThis.CareConfirm(t('Delete this reusable pattern? Existing page copies remain unchanged.','Dieses Muster löschen? Bestehende Seitenkopien bleiben unverändert.')))return;try{const data=await request('/manage/builder-library/',{operation,id:pattern?.id||'',version:libraryVersion});library=data.library;libraryVersion=data.version;defaultTemplate=data.default;status=t('Library updated','Bibliothek aktualisiert');await refreshPreview();}catch(e){error=e.message;}}
 function applyWorkspace(next,rules){preferences=next;workspaceRules=rules;if(designing&&element?.type==='element'){element.style??=createTextStyle();element.box??=newBox();}tab='content';endDrag();if(!feature('navigation')&&['structure','modules'].includes(drawer))drawer='';if(!layouts&&drawer==='patterns')drawer='';if(!feature('wireframe')&&drawer==='wireframe')drawer='';if(!feature('globalStyles')&&drawer==='globals')drawer='';if(!feature('help')&&drawer==='help')drawer='';if(!feature('fullscreen'))fullscreen=false;if(!feature('devices'))device='desktop';if(!feature('autosave')){autosave=false;clearTimeout(autoTimer);}canvasTools?.hideModuleTools?.();tick().then(()=>{if(canvasReady)wireCanvas();});}
 $effect(()=>{if(drawer&&drawerScroller)drawerScroller.scrollTop=0;});
 $effect(()=>{if(panel==='settings'&&inspectorScroller){selected;tab;inspectorScroller.scrollTop=0;}});
 // Native hover/focus help applies to current and future controls in the shared editor.
 $effect(()=>{if(!builderRoot)return;const help=()=>{for(const node of builderRoot.querySelectorAll('button,summary,input,select,textarea,[role=textbox]'))if(!node.title){const text=node.getAttribute('aria-label')||node.textContent?.trim()||node.closest('label')?.textContent?.trim();if(text)node.title=text;}};const observer=new MutationObserver(help);observer.observe(builderRoot,{childList:true,subtree:true});help();return()=>observer.disconnect();});
 onMount(()=>{try{autosave=localStorage.getItem('care-builder-autosave')==='1';}catch{}Promise.resolve(initialState??request('/manage/builder/'+pageId+'/state/')).then(data=>{document=data.document;sources=data.sources;page=data.page;permalinkOrigin=data.origin||location.origin;pathLocked=!!data.pathLocked;pathPrefix=data.pathPrefix||'/';autoDraftOriginalPath=page.autoDraft?page.path:'';caps=data.permissions;workspaceRules=data.workspaceRules||{};preferences=data.workspacePreferences||{};bodyAuthoring=data.authoring;modules=data.modules;moduleAccess=data.moduleAccess||{};mediaAccess=data.mediaAccess!==false;if(String(page.category||'').startsWith('event-'))panel='settings';token=data.token;language=data.language||'en';library=data.library;libraryVersion=data.libraryVersion;defaultTemplate=data.defaultTemplate;patternKind=page.kind==='article'?'post':'page';expanded=document.nodes.filter(n=>n.tag==='main').map(n=>n.id);const initial=feature('navigation')?(document.nodes.find(n=>n.tag==='main')||document.nodes.find(n=>n.type==='element')):records().find(r=>r.node.type==='element'&&['h1','h2','h3','p','img'].includes(r.node.tag))?.node;if(initial)pick(initial.id);overview=true;status=t('Draft loaded · publication unchanged','Entwurf geladen · Veröffentlichung unverändert');refreshPreview();}).catch(e=>{error=e.message;finishEditorBoot();});
 const receive=async e=>{if(e.origin!==location.origin||e.source!==mediaFrame?.contentWindow||e.data?.type!=='care:media-select')return;try{const data=await request('/manage/media/files/');const image=data.data.find(i=>i.type==='image'&&i.src===e.data.source);if(!image)throw Error('Choose a library image.');snapshot();if(mediaTarget==='featured'){page.featuredImage=image.src;page.featuredAlt=image.metadata?.alt_text||'';}else if(element?.tag==='img'){element.props.src=image.src;element.props.alt=image.metadata?.alt_text||'';}media.close();changed();}catch(e){error=e.message;}};
 const cancel=e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'&&!e.altKey){e.preventDefault();if(document&&!busy)save(false);return;}if(e.key==='Escape'){if(dragPayload)endDrag();else if(!previewDialog?.open&&!media?.open&&!exitDialog?.open&&!layoutDialog?.open)fullscreen=false;}};window.addEventListener('dragend',endDrag,true);window.addEventListener('keydown',cancel);const outside=e=>{if(!e.target.closest?.('.canvas-area'))canvasTools?.hideModuleTools?.();if(saveMenu&&!saveMenu.contains(e.target))saveMenu.open=false;};window.addEventListener('pointerdown',outside);const leaving=e=>{if(dirty){e.preventDefault();e.returnValue='';}};window.addEventListener('message',receive);window.addEventListener('beforeunload',leaving);return()=>{canvasEvents?.abort();canvasTools?.destroy();window.removeEventListener('dragend',endDrag,true);window.removeEventListener('keydown',cancel);window.removeEventListener('pointerdown',outside);live=false;clearTimeout(renderTimer);clearTimeout(autoTimer);window.removeEventListener('message',receive);window.removeEventListener('beforeunload',leaving);};});
</script>
<div class="builder care-editor-shell" class:fullscreen bind:this={builderRoot} use:editorFocus={fullscreen}>
 {#if !document}<div class="care-editor-loading" role="status"><span class="care-editor-spinner" aria-hidden="true"></span>{t('Loading editor…','Editor wird geladen…')}</div>{/if}
 <EditorToolbar builder={true} label={t('Page editor tools','Seiteneditor-Werkzeuge')}>
  {#snippet context()}
   {#if fullscreen}<EditorFullscreenButton active={true} {t} onclick={()=>{fullscreen=false;setTimeout(placeToolbar,0);}}/>{/if}
   <button class="exit-editor" aria-label={t('Exit','Beenden')} title={backToWriting?t('Back to writing','Zurück zum Schreiben'):t('Exit to dashboard','Zur Übersicht')} onclick={exitEditor} disabled={busy}>{t('Exit','Beenden')}</button>
   {#if feature('metadata')}
    <button class="page-title-toggle" aria-label={t('Toggle page details','Seitendetails ein- oder ausblenden')} aria-expanded={metadataOpen} title={t('Show or hide page title, description and URL','Seitentitel, Beschreibung und URL ein- oder ausblenden')} disabled={!page||isTemplate||page.globalLayout} onclick={()=>metadataOpen=!metadataOpen}><span class="toolbar-page-name">{isTemplate?t('Shared blog template','Gemeinsame Blogvorlage'):page?.title||t('Visual builder','Visueller Editor')}</span><span class="care-chevron care-chevron--down" aria-hidden="true"></span></button>
   {:else}<strong class="toolbar-page-name">{page?.title}</strong>{/if}
   <span class="toolbar-status" role="status" title={status}>{status}</span>
  {/snippet}
  {#snippet actions()}
   {#if feature('history')}
    <div class="toolbar-history" role="group" aria-label={t('History','Verlauf')}>
     <button aria-label={t('Undo','Rückgängig')} onclick={()=>history('undo')} disabled={!undo.length||busy}><BuilderIcon name="undo" size={17}/></button>
     <button aria-label={t('Redo','Wiederholen')} onclick={()=>history('redo')} disabled={!redo.length||busy}><BuilderIcon name="redo" size={17}/></button>
    </div>
   {/if}
   {#if feature('autosave')}<label class="autosave"><input type="checkbox" aria-label="Autosave drafts" checked={autosave} onchange={e=>setAutosave(e.currentTarget.checked)}>{t('Autosave drafts','Entwürfe automatisch speichern')}</label>{/if}
   <button aria-label={t('Preview','Vorschau')} onclick={openPreview} disabled={!document||busy}><BuilderIcon name="preview" size={17}/><span class="toolbar-action-label">{t('Preview','Vorschau')}</span></button>
   {#if feature('fullscreen')&&!fullscreen}<EditorFullscreenButton active={fullscreen} {t} disabled={!document} onclick={()=>{fullscreen=!fullscreen;setTimeout(placeToolbar,0);}}/>{/if}
   <button class="workspace-shortcut" aria-label={t("Open Editing tools","Editor-Werkzeuge öffnen")} title={t('Choose your editing tools','Bearbeitungswerkzeuge auswählen')} aria-expanded={drawer==='workspace'} onclick={()=>toggleDrawer('workspace')}><BuilderIcon name="workspace" size={17}/><span class="toolbar-action-label">{t("Editing tools","Editor-Werkzeuge")}</span></button>
   {#if feature('devices')}<nav class="devices" aria-label={t('Preview device','Vorschaugerät')}>{#each ['desktop','tablet','mobile'] as d}<button class:active={device===d} aria-label={d} title={t(d==='desktop'?'Desktop preview':d==='tablet'?'Tablet preview':'Mobile preview',d==='desktop'?'Desktop-Vorschau':d==='tablet'?'Tablet-Vorschau':'Mobil-Vorschau')} aria-pressed={device===d} onclick={()=>device=d}><BuilderIcon name={d}/></button>{/each}</nav>{/if}
  {/snippet}
  {#snippet saveControls()}
   <a class="saved-changes-button" href={'/manage/content-view/'+pageId+'/?saved='+(page?.version||1)} target="_blank" rel="noopener noreferrer" title={t('Shows the last saved draft. Save first to include current edits.','Zeigt den zuletzt gespeicherten Entwurf. Neue Änderungen zuerst speichern.')} aria-label={t('Open saved changes ↗','Gespeicherte Änderungen ↗')} aria-disabled={isTemplate||!!page?.autoDraft}><span class="toolbar-action-label">{t('Open saved changes','Gespeicherte Änderungen')}</span><BuilderIcon name="external" size={15}/></a>
   <div class="save-split"><button class="primary" onclick={()=>save(isEvent&&!!caps.publish&&feature('publishing'))} disabled={!document||busy}>{busy?t('Saving…','Speichern…'):isEvent&&caps.publish&&feature('publishing')?(page?.wasPublished?t('Update event','Termin aktualisieren'):t('Publish event','Termin publizieren')):t('Save','Speichern')}</button>{#if layouts&&designing||caps.publish&&feature('publishing')}<details class="save-dropdown care-disclosure-icon" bind:this={saveMenu}><summary aria-label={t('Save options','Speicheroptionen')} title={t('Save options','Speicheroptionen')}></summary><div class="save-dropdown-menu"><button onclick={()=>{saveMenu.open=false;save(false);}} disabled={!document||busy}>{t('Save draft','Entwurf speichern')}</button>{#if caps.publish&&feature('publishing')}<button onclick={()=>{saveMenu.open=false;save(true);}} disabled={!document||busy}>{isTemplate?t('Publish template','Vorlage veröffentlichen'):page?.globalLayout?t('Publish global layout','Globales Layout veröffentlichen'):isEvent?t('Publish event','Termin publizieren'):t('Publish page','Seite veröffentlichen')}</button>{/if}{#if layouts&&designing&&!isTemplate&&!page?.globalLayout}<button onclick={()=>{saveMenu.open=false;openLayoutDialog();}} disabled={!document||busy}>{t('Save page as layout','Seite als Layout speichern')}</button>{/if}{#if layouts&&(designing||caps.posts)}<a href="/manage/layouts/" target="_blank" rel="noopener noreferrer">{t('Layout library','Layout-Bibliothek')}</a>{/if}</div></details>{/if}</div>
  {/snippet}
 </EditorToolbar>
 {#if page&&!isTemplate&&!page.globalLayout}<section class="page-metadata" hidden={!metadataOpen||(!page.autoDraft&&!feature('metadata'))} aria-label={t('Page details','Seitendetails')}>
 <label>{isEvent?t('Event title','Veranstaltungstitel'):page.kind==='article'?t('Post title','Beitragstitel'):t('Page title','Seitentitel')}<input aria-label="Page title" bind:value={page.title} maxlength="255" readonly={!page.autoDraft&&!caps.settings&&!authoring} onfocus={snapshot} oninput={change}></label>
 <div class="permalink"><PermalinkEditor origin={permalinkOrigin} path={displayedPath} editable={(!!page.autoDraft||!!caps.settings)&&!pathLocked} lockedReason={pathLocked?t('The homepage address is fixed.','Die Startseiten-Adresse ist festgelegt.'):''} {language} onchange={next=>{snapshot();page.path=next;changed();}}/>{#if page.kind==='article'&&(caps.settings||authoring)}<label class="header-category">{t('Category','Kategorie')}:<select aria-label="Post category" bind:value={page.category} onfocus={snapshot} onchange={change}>{#each Object.entries(modules.categories||{}).filter(([key])=>String(key).startsWith('event-')===isEvent) as [key,name]}<option value={key}>{typeof name==='object'?name.name||name.label||key:name}</option>{/each}</select></label>{/if}</div>
 <label>{t('Description','Beschreibung')}<textarea class="page-description" aria-label="Page summary" bind:value={page.description} maxlength="500" rows="1" readonly={!page.autoDraft&&!caps.settings&&!authoring} onfocus={snapshot} oninput={change}></textarea></label>
 </section>{/if}
 {#if error}<p class="error" role="alert">{error}</p>{/if}
 {#if document}
 <div class="workspace editor-workspace care-disclosure-region" class:panel-open={panel==='settings'} class:drawer-open={!!drawer} class:settings-drawer={!!drawer} bind:this={workspaceElement}>
 <nav class="editor-rail" aria-label={t('Editor panels','Editor-Bereiche')}>
 {#if adding}<button class:active={drawer==='modules'} aria-pressed={drawer==='modules'} aria-label={t("Add blocks","Bausteine hinzufügen")} title={t("Add blocks","Bausteine hinzufügen")} onclick={()=>toggleDrawer('modules')}><BuilderIcon name="plus"/></button>{/if}
 {#if feature('navigation')}<button class:active={drawer==='structure'} aria-pressed={drawer==='structure'} aria-label={t('Page sections','Seitenabschnitte')} title={t("Page outline · find and organise page content","Seitenübersicht · Seiteninhalte finden und anordnen")} onclick={()=>toggleDrawer('structure')}><BuilderIcon name="layers"/></button>{/if}
 <button class:active={panel==='settings'} aria-pressed={panel==='settings'} aria-label={t("Block settings","Baustein-Einstellungen")} title={t("Block settings","Baustein-Einstellungen")} onclick={toggleInspector}><BuilderIcon name="settings"/></button>
 {#if layouts&&designing}<button class:active={drawer==='patterns'} aria-pressed={drawer==='patterns'} aria-label={t('Content library','Inhaltsbibliothek')} title={t('Saved sections and page layouts','Gespeicherte Abschnitte und Seitenlayouts')} onclick={()=>toggleDrawer('patterns')}><BuilderIcon name="library"/></button>{/if}
 {#if caps.shared&&designing&&feature('globalStyles')}<button class:active={drawer==='globals'} aria-pressed={drawer==='globals'} aria-label={t('Global styles','Globale Stile')} title={t('Global colours, fonts and spacing','Globale Farben, Schriften und Abstände')} onclick={()=>toggleDrawer('globals')}><BuilderIcon name="palette"/></button>{/if}
 <span class="rail-divider"></span>
 {#if feature('wireframe')}<button class:active={drawer==='wireframe'} aria-pressed={drawer==='wireframe'} aria-label={t('Wireframe view','Strukturansicht')} title={t('Wireframe','Strukturansicht')} onclick={()=>toggleDrawer('wireframe')}><BuilderIcon name="wireframe"/></button>{/if}
 <button class:active={drawer==='workspace'} aria-pressed={drawer==='workspace'} aria-label={t("Editing tools","Editor-Werkzeuge")} title={t("Editing tools preferences","Editor-Einstellungen")} onclick={()=>toggleDrawer('workspace')}><BuilderIcon name="workspace"/></button>
 {#if feature('help')}<button class:active={drawer==='help'} aria-pressed={drawer==='help'} aria-label={t('Editor help','Editor-Hilfe')} title={t('Editing guide and keyboard shortcuts','Bearbeitungshilfe und Tastenkürzel')} onclick={()=>toggleDrawer('help')}><BuilderIcon name="help"/></button>{/if}
 <button class="close-panel" aria-label={t('Close editor panel','Editor-Bereich schließen')} title={t('Close open panels','Geöffnete Bereiche schließen')} disabled={!panel&&!drawer} onclick={()=>{panel='';drawer='';}}><BuilderIcon name="left"/></button>
 </nav>
 <aside class="navigator" hidden={!['structure','modules','patterns'].includes(drawer)}>
  <div class="panel-heading">
   <h2>{drawer==='modules'?t('Content blocks','Inhaltsbausteine'):drawer==='patterns'?t('Content library','Inhaltsbibliothek'):t("Page outline","Seitenübersicht")}</h2>
   <button aria-label={t('Close page sections','Seitenabschnitte schließen')} onclick={()=>drawer=''}><BuilderIcon name="close" size={16}/></button>
  </div>
  <div class="drawer-body" bind:this={drawerScroller}>
   <div hidden={drawer!=='structure'}>
    <label class="drawer-search"><BuilderIcon name="search" size={15}/><input type="search" aria-label={t("Search page outline","Seitenübersicht durchsuchen")} placeholder={t("Search page outline…","Seitenübersicht durchsuchen…")} bind:value={layerSearch}></label>
    <div class="layer-actions"><button onclick={()=>expanded=records().filter(r=>r.node.children?.length).map(r=>r.node.id)}>{t('Expand all','Alle öffnen')}</button><button onclick={()=>expanded=[]}>{t('Collapse all','Alle schließen')}</button></div>
 {#snippet tree(nodes,depth)}
  {#each nodes as node (node.id)}
   {#if node.type!=='text'&&layerMatch(node)}
    <div class="tree-branch">
     <div class="tree-row" class:current={selected===node.id} class:drop={dropTarget===node.id}>
      {#if node.children?.some(n=>n.type!=='text')}<button class="expand" type="button" aria-label={t('Expand or collapse ','Öffnen oder schließen ')+label(node)} aria-expanded={expanded.includes(node.id)} onclick={()=>expanded=expanded.includes(node.id)?expanded.filter(x=>x!==node.id):[...expanded,node.id]}><span class="care-chevron" class:care-chevron--right={!expanded.includes(node.id)} aria-hidden="true"></span></button>{:else}<span class="layer-indent" aria-hidden="true"></span>{/if}
      <button class="node" aria-current={selected===node.id?'true':undefined} draggable={moving&&node.tag!=='img'&&node.tag!=='main'&&node.type!=='locked'} ondragstart={e=>startDrag(e,{kind:'move',id:node.id})} ondragend={endDrag} ondragover={e=>{if(arranging&&dragging){e.preventDefault();dropTarget=node.id;}}} ondrop={e=>{e.preventDefault();e.stopPropagation();drop(node.id);}} title={layerHint(node,sources)||label(node)} onclick={()=>selectLayer(node.id)}><span class="layer-label"><BuilderIcon name={node.tag==='img'?'image':/^h[1-6]$|^p$/.test(node.tag)?'text':'section'} size={14}/>{label(node)}</span>{#if layerHint(node,sources)}<small aria-hidden="true">{layerHint(node,sources)}</small>{/if}</button>
     </div>
     {#if node.children?.length&&(expanded.includes(node.id)||layerSearch.trim())}<div class="tree-children">{@render tree(node.children,depth+1)}</div>{/if}
     {#if arranging&&dragging&&container(node)}<button class="drop-inside" ondragover={e=>{e.preventDefault();dropTarget=node.id;}} ondrop={e=>{e.preventDefault();e.stopPropagation();drop(node.id,true);}}>{t('Drop inside ','Hier ablegen: ')+label(node)}</button>{/if}
    </div>
   {/if}
  {/each}
 {/snippet}
    {@render tree(document.nodes,0)}
   </div>
   {#if drawer==='modules'&&adding}
    <div class="insertion-context"><small>{chosen?(container(chosen)?t('Adding inside','Einfügen in'):t('Adding after','Einfügen nach')):t('Adding to the page','Auf der Seite einfügen')}</small><strong>{chosen?layerHint(chosen,sources)||label(chosen):page?.title}</strong>{#if feature('navigation')}<button onclick={()=>drawer='structure'}>{t('Choose position','Position auswählen')}</button>{/if}</div>
    <label class="drawer-search"><BuilderIcon name="search" size={15}/><input type="search" aria-label={t("Find a block","Baustein finden")} placeholder={t("Find a block…","Baustein finden…")} bind:value={moduleSearch}></label>
    <div class="module-buttons">
     {#each moduleGroups as group (group.id)}
      {@const choices=moduleChoices.filter(([key])=>group.keys.includes(key))}
      {#if choices.length}
       <details class="panel-section" open={group.id==='content'||!!moduleSearch.trim()}>
        <summary>{group.label}</summary>
        <div class="module-list">
         {#each choices as [key,value] (key)}
          <button draggable={moving&&key!=='image'} ondragstart={e=>startDrag(e,{kind:'module',type:key})} ondragend={endDrag} onclick={()=>add(key)}><BuilderIcon name={moduleIcons[key]||'plus'} size={17}/><span>{adminLabel(value.label,language)}</span></button>
         {/each}
        </div>
       </details>
      {/if}
     {/each}
    </div>
    {#if !moduleChoices.length}<p role="status">{t("No matching blocks. Try text, image or section.","Keine passenden Bausteine. Versuchen Sie Text, Bild oder Abschnitt.")}</p>{/if}
    {#if !isTemplate&&!layoutBody&&(modules.fieldDefs||[]).some(f=>detailApplies(f,page))}<section class="drawer-section"><h3>{t('Content details','Inhaltsangaben')}</h3><div class="module-list">{#each (modules.fieldDefs||[]).filter(f=>detailApplies(f,page)) as field}<button draggable="true" ondragstart={e=>startDrag(e,{kind:'binding',binding:'field:'+field.key})} ondragend={endDrag} onclick={()=>addBinding('field:'+field.key)}><BuilderIcon name="plus" size={17}/>{adminFieldLabel(field,language)}</button>{/each}</div></section>{/if}
    {#if isTemplate||layoutBody}<section class="drawer-section"><h3>{t('Dynamic post fields','Dynamische Beitragsfelder')}</h3><div class="module-list">{#each modules.bindings as binding}<button draggable="true" ondragstart={e=>startDrag(e,{kind:'binding',binding})} ondragend={endDrag} onclick={()=>addBinding(binding)}><BuilderIcon name="plus" size={17}/>{binding}</button>{/each}</div></section>{/if}
   {/if}
   {#if drawer==='patterns'&&designing&&layouts}
    <ContentLibrary {library} {language} dragEnabled={moving} canUse={p=>!isTemplate&&adding&&allowedModules(p.document.nodes)} onuse={applyPattern} onremove={p=>libraryAction('delete',p)} onstart={(e,p)=>startDrag(e,{kind:'pattern',id:p.id})} onend={endDrag}/>
    <details class="panel-section pattern-create">
     <summary>{t('Keep content for reuse','Inhalt wiederverwenden')}</summary>
     <div class="section-fields">
     <label>{t('Saved content name','Name des gespeicherten Inhalts')}<input aria-label={t('Saved content name','Name des gespeicherten Inhalts')} bind:value={patternName} maxlength="100"></label>
     <label>{t('Save full page as','Ganze Seite speichern als')}<select bind:value={patternKind}><option value="page">{t('Page','Seite')}</option><option value="post">{t('Post content','Beitragsinhalt')}</option></select></label>
     <div class="pattern-actions">
      <button onclick={()=>savePattern(false)} disabled={!patternName.trim()||isTemplate}>{t('Save full-page copy','Vollständige Seitenkopie speichern')}</button>
      <button onclick={()=>savePattern(true)} disabled={!patternName.trim()||!chosen||isTemplate}>{t('Save selected block','Ausgewählten Baustein speichern')}</button>
     </div>
     </div>
    </details>
    {#if caps.shared}
     <details class="panel-section pattern-create">
      <summary>{t('Shared blog design','Gemeinsames Blogdesign')}</summary>
      <div class="section-fields">
      <p>{t('Apply one layout to multiple posts. Each post keeps its own content.','Wenden Sie ein Layout auf mehrere Beiträge an. Jeder Beitrag behält seinen eigenen Inhalt.')}</p>
      <button onclick={()=>editTemplate()}>{t('Create blog template','Blogvorlage erstellen')}</button>
      {#each Object.values(library).filter(p=>p.kind==='template') as pattern (pattern.id)}
       <div class="pattern">
        <div class="pattern-name"><strong>{pattern.name}</strong>{#if defaultTemplate===pattern.id}<small>{t('Current blog design','Aktuelles Blogdesign')}</small>{/if}</div>
        <div class="pattern-actions">
         <button onclick={()=>editTemplate(pattern)}>{t('Edit template','Vorlage bearbeiten')}</button>
         <button onclick={()=>libraryAction('default',pattern)}>{t('Use as shared blog design','Als gemeinsames Blogdesign verwenden')}</button>
         <button class="pattern-icon" aria-label={t('Delete template','Vorlage löschen')} onclick={()=>libraryAction('delete',pattern)}><BuilderIcon name="trash" size={16}/></button>
        </div>
       </div>
      {/each}
      {#if defaultTemplate}<button onclick={()=>libraryAction('default',null)}>{t('Restore theme blog design','Blogdesign des Themes wiederherstellen')}</button>{/if}
      </div>
     </details>
    {/if}
   {/if}
  </div>
 </aside>
 <section bind:this={canvasHost} class="canvas-area" aria-label={t('Page preview','Seitenvorschau')}>{#if emptyCanvas&&adding}<div class="empty-canvas-help"><strong>{t('Start building your page','Beginnen Sie mit Ihrer Seite')}</strong><p>{t('Add text, an image or a section. You can also start with a saved layout.','Fügen Sie Text, ein Bild oder einen Abschnitt hinzu. Oder beginnen Sie mit einem gespeicherten Layout.')}</p><div><button onclick={()=>{drawer='modules';moduleSearch='';}}>{t('Add content','Inhalt hinzufügen')}</button>{#if layouts&&designing}<button onclick={()=>toggleDrawer('patterns')}>{t('Browse saved content','Gespeicherte Inhalte ansehen')}</button>{/if}</div></div>{/if}<div class="canvas" style:width={virtualWidth*scale+'px'} style:height={(isEvent?eventCanvasHeight*scale:workspaceHeight)+'px'}>{#if !canvasReady}<div class="canvas-loading" role="status"><div class="care-editor-loading"><span class="care-editor-spinner" aria-hidden="true"></span>{t('Loading page preview…','Seitenvorschau wird geladen…')}</div></div>{/if}<iframe class:canvas-ready={canvasReady} style:width={virtualWidth+'px'} style:height={(isEvent?eventCanvasHeight:workspaceHeight/scale)+'px'} style:transform={'scale('+scale+')'} bind:this={frame} title="Real page builder preview" sandbox="allow-same-origin allow-scripts" srcdoc={html} onload={wireCanvas}></iframe></div>

 {#if isEvent&&(caps.settings||authoring)&&(page.autoDraft||feature('metadata'))}<section class="event-metadata" aria-label={t('Event details','Veranstaltungsdetails')}><h2>{t('Event details','Veranstaltungsdetails')}</h2><div class="event-fields">{#each (modules.fieldDefs||[]).filter(d=>detailApplies(d,page)) as field (field.key)}<ContentDetail {field} value={page.fields?.[field.key]??''} values={page.fields||{}} options={modules.fieldOptions||{}} {language} contentLocale={page.locale} {mediaAccess} onchange={value=>{snapshot();setField(field.key,value);}}/>{/each}</div></section>{/if}
</section>
 <aside class="utility-panel wireframe-panel" hidden={drawer!=='wireframe'}><div class="panel-heading"><strong>{t('Wireframe','Strukturansicht')}</strong><button aria-label={t('Close panel','Bereich schließen')} onclick={()=>drawer=''}><BuilderIcon name="close" size={16}/></button></div><div class="drawer-body"> {#if drawer==='wireframe'}<WireframeView compact={true} nodes={document.nodes} {sources} {selected} {label} {language} {moving} {adding} dragging={!!dragPayload} select={selectLayer} action={moduleAction} start={startDrag} end={endDrag} valid={spot=>!!validDrop(spot,treeIndex(document))} drop={performDrop} addTo={key=>{pick(key);drawer='modules';}}/>{/if}</div></aside>
 <aside class="workspace-panel" hidden={drawer!=='workspace'}><div class="panel-heading"><strong>{t("Editing tools","Editor-Werkzeuge")}</strong><button aria-label={t("Close Editing tools","Editor-Werkzeuge schließen")} onclick={()=>drawer=''}><BuilderIcon name="close" size={16}/></button></div><div class="drawer-body">{#if drawer==='workspace'}<WorkspacePanel {language} {request} onapply={applyWorkspace}/>{/if}</div></aside>
 <aside class="utility-panel" class:global-panel={drawer==='globals'} hidden={!['help','globals'].includes(drawer)}><div class="panel-heading"><strong>{drawer==='globals'?t('Global styles','Globale Stile'):t('Editing guide','Bearbeitungshilfe')}</strong><button title={t('Close panel','Bereich schließen')} aria-label={t('Close tools','Werkzeuge schließen')} onclick={()=>drawer=''}><BuilderIcon name="close"/></button></div>
 <div class="drawer-body">
 {#if drawer==='globals'&&caps.shared&&designing&&feature('globalStyles')}<GlobalStylesPanel {language} {request} onpublish={refreshPreview}/>{:else if drawer==='help'}<div class="editor-help"><p>{t('Your page is the canvas. Click what you want to change.','Ihre Seite ist die Arbeitsfläche. Klicken Sie an, was Sie ändern möchten.')}</p>
 <details open><summary>{t('Edit text and images','Text und Bilder bearbeiten')}</summary><p>{t('Click text to type on the page, or use the Content panel. Click an image to replace it, set alternative text, or move its focal point.','Text anklicken und auf der Seite schreiben oder den Bereich Inhalt verwenden. Bild anklicken, um es zu ersetzen, Alternativtext einzugeben oder den Fokuspunkt zu verschieben.')}</p></details>
 <details><summary>{t("Find a section or block","Abschnitt oder Baustein finden")}</summary><p>{t("Page outline show the page structure. Search by visible text, expand a group, and select its block. The right panel follows your selection.","Seitenübersicht zeigen den Seitenaufbau. Nach sichtbarem Text suchen, eine Gruppe öffnen und ein Baustein auswählen. Rechts erscheinen dessen Einstellungen.")}</p><button onclick={()=>drawer='structure'}>{t("Open Page outline","Seitenübersicht öffnen")}</button></details>
 <details><summary>{t('Arrange the page','Seite anordnen')}</summary><p>{t("Hover a block for its tools. Drag the handle to a highlighted drop area. Duplicate creates an independent copy. Delete asks for confirmation; Undo can restore it. Images use movement controls instead of dragging.","Baustein mit der Maus berühren, um Werkzeuge zu sehen. Den Griff auf eine hervorgehobene Ablage ziehen. Duplizieren erstellt eine unabhängige Kopie. Löschen fragt nach; Rückgängig stellt sie wieder her. Bilder werden über die Anordnungswerkzeuge verschoben.")}</p></details>
 <details><summary>{t('Save, preview and publish','Speichern, Vorschau und Veröffentlichen')}</summary><p>{t('Save keeps your draft. Preview shows current changes without the editing tools. Open saved changes shows the last saved draft in a new tab. Publish in the Save menu makes changes public.','Speichern sichert Ihren Entwurf. Vorschau zeigt aktuelle Änderungen ohne Werkzeuge. Gespeicherte Änderungen öffnet den letzten Entwurf in einem neuen Tab. Veröffentlichen im Speichermenü macht Änderungen öffentlich.')}</p></details>
 <details><summary>{t('Keyboard shortcuts','Tastenkürzel')}</summary><dl><dt>Ctrl / ⌘ + S</dt><dd>{t('Save draft','Entwurf speichern')}</dd><dt>Ctrl / ⌘ + B, I, U</dt><dd>{t('Format selected text','Ausgewählten Text formatieren')}</dd><dt>Esc</dt><dd>{t('Cancel a drag or close a menu','Ziehen abbrechen oder Menü schließen')}</dd><dt>← / →</dt><dd>{t('Switch focused settings tabs','Fokussierte Einstellungsreiter wechseln')}</dd></dl></details>
 </div>{/if}
 </div></aside>
 <aside class="inspector" class:inspector-overview={overview} hidden={panel!=='settings'}>
  <div class="inspector-identity">
  <div class="panel-heading">{#if selectedRecord?.parent&&feature('navigation')}<button title={t('Select surrounding group','Übergeordnete Gruppe auswählen')} aria-label={t('Select surrounding group','Übergeordnete Gruppe auswählen')} onclick={()=>pick(selectedRecord.parent.id)}><BuilderIcon name="left" size={16}/></button>{/if}<BuilderIcon name={element?.tag==='img'?'image':richText?'text':'section'} size={16}/><strong>{chosen?label(chosen):t('Page settings','Seiteneinstellungen')}</strong><button aria-label={t("Close block settings","Baustein-Einstellungen schließen")} onclick={()=>panel=''}><BuilderIcon name="close" size={16}/></button></div>
  {#if !overview&&element&&layerHint(element,sources)}<p class="inspector-selection-summary" title={layerHint(element,sources)}>{layerHint(element,sources)}</p>{/if}
  </div>
  <div class="inspector-intro">
   {#if !overview&&chosen&&feature('navigation')} <details class="selection-location" bind:open={locationOpen}>
 <summary aria-label={t('Location on page','Position auf der Seite')} title={t('Select a surrounding section or group','Übergeordneten Abschnitt oder Gruppe auswählen')}><svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m3 7 9-4 9 4-9 4Zm0 5 9 4 9-4M3 17l9 4 9-4"/></svg><span>{t('Page content','Seiteninhalt')}{#if breadcrumbs.length>1}<span class="care-chevron care-chevron--right" aria-hidden="true"></span><small>{label(breadcrumbs[breadcrumbs.length-2])}</small>{/if}</span></summary>
 <nav class="selection-breadcrumbs" aria-label={t('Selection path','Auswahlpfad')}>
 {#if breadcrumbs.length}{#each breadcrumbs as ancestor,i}<button style={'--depth:'+Math.min(i,5)} aria-label={t('Select ','Auswählen: ')+label(ancestor)} aria-current={ancestor.id===selected?'true':undefined} title={[label(ancestor),layerHint(ancestor,sources)].filter(Boolean).join(' · ')} onclick={()=>{pick(ancestor.id);locationOpen=false;}}><span>{label(ancestor)}</span><small>{layerHint(ancestor,sources)}</small></button>{/each}{:else}<span>{t('Select something on the page to begin','Zum Beginnen etwas auf der Seite auswählen')}</span>{/if}
 </nav></details>{/if}
   <div role="toolbar" tabindex="-1" class="tabs care-tabs" aria-label={t("Block setting sections","Baustein-Einstellungen")} onkeydown={tabKeys}>
    <button class:active={tab==='content'} aria-pressed={tab==='content'} onclick={()=>changeTab('content')}>{t('Content','Inhalt')}</button>
    {#if designing&&!overview}
     <button class:active={tab==='design'} aria-pressed={tab==='design'} onclick={()=>changeTab('design')}>{t('Design','Design')}</button>
     <button class:active={tab==='advanced'} aria-pressed={tab==='advanced'} onclick={()=>changeTab('advanced')}>{t('Advanced','Erweitert')}</button>
    {/if}
   </div>
   {#if !overview&&(chosen||canEditPageDetails)}
    <label class="drawer-search settings-search">
     <BuilderIcon name="search" size={14}/>
     <input type="search" aria-label={t('Find a setting','Einstellung finden')} placeholder={t('Search settings…','Einstellungen suchen…')} bind:value={settingSearch} onfocus={()=>locationOpen=false}>
    </label>
   {/if}
  </div>
  <div class="inspector-scroll" bind:this={inspectorScroller}>
   {#if settingSearch.trim()}
    <div class="setting-results" aria-live="polite">
     {#each settingChoices as [nextTab,key,name] (key)}
      <button onclick={()=>openSetting(nextTab,key)}>{name}<BuilderIcon name="chevron" size={12}/></button>
     {:else}<p>{t('No matching setting for this selection.','Keine passende Einstellung für diese Auswahl.')}</p>{/each}
    </div>
   {/if}
   {#key selected+':'+tab}
    <div class="inspector-body" hidden={!!settingSearch.trim()}>
     {#if overview}<div class="editor-overview"><p>{t('Select text or an image on the page to start editing.','Text oder Bild auf der Seite auswählen, um mit der Bearbeitung zu beginnen.')}</p><div>{#if feature('navigation')}<button onclick={()=>drawer='structure'}><BuilderIcon name="layers" size={15}/>{t('Find a block','Baustein finden')}</button>{/if}{#if canEditPageDetails}<button onclick={()=>{overview=false;openSetting('content','page-details');}}><BuilderIcon name="page" size={15}/>{detailsLabel}</button>{/if}</div></div>{:else}
     {#if isTemplate}<div class="section-fields">
      <label>{t('Template name','Vorlagenname')}<input aria-label="Template name" bind:value={templateName} oninput={()=>changed(false)}></label><p class="context">{t('Template changes affect posts only after publishing. Each post supplies its own content.','Vorlagenänderungen wirken erst nach dem Veröffentlichen. Jeder Beitrag liefert seinen eigenen Inhalt.')}</p><button onclick={leaveTemplate}>{t('Return to page','Zurück zur Seite')}</button>
     </div>{/if}
     {#if tab==='design'||tab==='advanced'}
      {#if element?.type==='element'}
       {#if tab==='design'}
        <p class="device-context">{t(device==='desktop'?'Desktop styles':device==='tablet'?'Tablet styles':'Mobile styles',device==='desktop'?'Desktop-Stile':device==='tablet'?'Tablet-Stile':'Mobil-Stile')}</p>
        {#if container(element)}
         <details class="panel-section" data-setting-group="layout"><summary>{t('Layout & alignment','Layout und Ausrichtung')}</summary><div class="section-fields"><p class="context">{t('These settings apply to the selected group on the chosen device. Blank keeps the existing layout.','Diese Einstellungen gelten für die ausgewählte Gruppe auf diesem Gerät. Leere Werte behalten das bisherige Layout.')}</p><div class="column-presets" role="group" aria-label={t('Column layout','Spaltenlayout')}>{#each [1,2,3,4] as count}<button type="button" aria-label={t('Use columns: ','Spalten verwenden: ')+count} aria-pressed={element.columns===count} onclick={()=>{snapshot();element.columns=count;changed();}}><span aria-hidden="true">{#each Array(count) as _}<i></i>{/each}</span><small>{count}</small></button>{/each}</div>{#each Object.entries(modules.layout.fields) as [key,values]}<label>{({display:t('Layout method','Layoutmethode'),direction:t('Flex direction','Flex-Richtung'),align:t('Align items','Elemente ausrichten'),justify:t('Distribute items','Elemente verteilen'),wrap:t('Wrap items','Elemente umbrechen'),proportions:t('Column proportions','Spaltenverhältnis')})[key]}<select aria-label={'Layout '+key} value={layoutValue(key)} onchange={e=>setLayout(key,e.currentTarget.value)}><option value="">{t('Keep original / inherit','Original / geerbt')}</option>{#each values as value}<option value={value}>{value}</option>{/each}</select></label>{/each}<label>{t('Columns on this device','Spalten auf diesem Gerät')}<select aria-label="Responsive grid columns" value={layoutValue('columns')} onchange={e=>setLayout('columns',e.currentTarget.value)}><option value="">{t('Automatic','Automatisch')}</option>{#each modules.layout.columns as count}<option value={count}>{count}</option>{/each}</select></label><label>{t('Grid columns','Rasterspalten')}<select aria-label="Grid columns" value={element.columns||''} onchange={e=>{snapshot();if(e.currentTarget.value)element.columns=Number(e.currentTarget.value);else delete element.columns;changed();}}><option value="">{t('Keep original layout','Ursprüngliches Layout behalten')}</option>{#each modules.layout.columns as count}<option value={count}>{count}</option>{/each}</select></label></div></details>
        {/if}
        {#if element.style}
         <TextStyleControls bind:style={element.style} {language} expanded={false} inspector={true} onstart={snapshot} onchange={change} ondevice={d=>device=d} onreset={()=>{snapshot();element.style=createTextStyle();changed();}}/>
        {/if}
        {#if element.box}
         <BoxControls bind:value={element.box} {device} {language} inspector={true} label="Selected block" grid={true} onstart={snapshot} onchange={change}/>
        {/if}
       {:else}
        {#key element.id}<AdvancedControls {element} {sources} {device} {language} onstart={snapshot} onchange={change} ondevice={d=>device=d}/>{/key}
        <details class="panel-section" data-setting-group="animation"><summary>{t('Animation','Animation')}</summary><div class="section-fields"><label>{t('Entrance animation','Eingangsanimation')}<select aria-label="Entrance animation" value={element.motion||'none'} onchange={e=>{snapshot();element.motion=e.currentTarget.value;changed();}}>{#each modules.motion as motion}<option value={motion}>{motion}</option>{/each}</select></label></div></details>
       {/if}
      {:else}
       <p class="inspector-hint">{t("Select an editable block on the canvas.","Bearbeitbaren Baustein in der Vorschau auswählen.")}</p>
      {/if}
      {#if caps.shared}<p class="inspector-footer"><a href="/manage/design/">{t('Shared styles, header and footer','Gemeinsame Stile, Kopf- und Fußzeile')}</a></p>{/if}
     {:else}
      {#if richText||editableText.length&&caps.text||canChangeTextType}
       <details class="panel-section" data-setting-group="text" open>
        <summary>{t('Text','Text')}</summary>
        <div class="section-fields">
         {#if richText}{#key element.id}<InlineTextEditor nodes={element.children} {sources} {language} allowLinks={caps.links&&feature('links')&&element.tag!=='a'} onstart={snapshot} allowBlocks={designing&&adding&&moving} allowAlignment={designing} align={element.style?.align||'inherit'} onalign={textAlign} onchange={updateRichText} />{/key}{:else if caps.text}{#each editableText as text}<label>{t('Text · also editable directly on the page','Text · auch direkt auf der Seite bearbeitbar')}<textarea aria-label={t('Block text','Bausteintext')} bind:value={text.text} maxlength="20000" onfocus={snapshot} oninput={change}></textarea></label>{/each}{/if}
         {#if canChangeTextType}<label>{t('Text type','Texttyp')}<select aria-label="Text type" bind:value={element.tag} onfocus={snapshot} onchange={change}>{#each ['h1','h2','h3','h4','h5','h6','p'] as tag}<option value={tag}>{tag.toUpperCase()}</option>{/each}</select></label>{/if}
        </div>
       </details>
      {/if}
      {#if element?.tag==='img'&&caps.images}
       <details class="panel-section" data-setting-group="image" open>
        <summary>{t('Image','Bild')}</summary><div class="section-fields">{#if currentProp('src')}<div class="selected-image-preview"><img src={currentProp('src')} alt=""><small>{currentProp('src').split('/').pop()}</small></div>{/if}{#if mediaAccess}<button onclick={()=>chooseImage()}>{t('Choose / replace image','Bild auswählen / ersetzen')}</button>{/if}<label>{t('Alternative text','Alternativtext')}<input aria-label="Image alternative text" value={currentProp('alt')} onchange={e=>prop('alt',e.currentTarget.value)}></label></div>
       </details>
      {/if}
      {#if canAdjustImage}
       <details class="panel-section" data-setting-group="image-position">
        <summary>{t('Image position & crop','Bildposition & Ausschnitt')}</summary>
        <div class="section-fields">{#key element.id}<ImageControls value={element.image||{}} src={currentProp('src')} {language} defaults={imageDefaults} onstart={snapshot} onchange={updateImage} />{/key}</div>
       </details>
      {/if}
      {#if element?.tag==='a'&&(designing||caps.links&&feature('links'))}
       <details class="panel-section" data-setting-group="link">
        <summary>{t('Link','Link')}</summary>
        <div class="section-fields">{#if element?.tag==='a'&&designing}<label>{t('Button style','Schaltflächenstil')}<select aria-label="Button style" value={element.variant||'theme'} onchange={e=>{snapshot();element.variant=e.currentTarget.value;changed();}}>{#each modules.button.variants as variant}<option value={variant}>{variant}</option>{/each}</select></label>{/if}{#if element?.tag==='a'&&caps.links&&feature('links')}<label>{t('Link destination','Linkziel')}<input aria-label="Link destination" value={currentProp('href')} onchange={e=>prop('href',e.currentTarget.value)}></label><label>{t('Open link','Link öffnen')}<select value={currentProp('target')||'_self'} onchange={e=>prop('target',e.currentTarget.value)}><option value="_self">{t('Same tab','Gleicher Tab')}</option><option value="_blank">{t('New tab','Neuer Tab')}</option></select></label>{/if}</div>
       </details>
      {/if}
      {#if chosen&&container(chosen)&&!richText&&feature('navigation')}<details class="panel-section element-list" data-setting-group="elements" open><summary>{t('Elements in this group','Elemente in dieser Gruppe')}<small>{(chosen.children||[]).filter(n=>n.type!=='text').length}</small></summary><div class="section-fields">{#each (chosen.children||[]).filter(n=>n.type!=='text') as child}<div class="element-item"><button class="element-select" onclick={()=>pick(child.id)} title={layerHint(child,sources)}><BuilderIcon name={child.tag==='img'?'image':/^h[1-6]$|^p$/.test(child.tag)?'text':'section'} size={15}/><span>{label(child)}<small>{layerHint(child,sources)}</small></span></button>{#if adding&&child.type!=='locked'}<button aria-label={t('Duplicate ','Duplizieren: ')+label(child)} title={t('Duplicate','Duplizieren')} onclick={()=>moduleAction(child.id,'duplicate')}><BuilderIcon name="duplicate" size={14}/></button><button aria-label={t('Delete ','Löschen: ')+label(child)} title={t('Delete','Löschen')} onclick={()=>moduleAction(child.id,'remove')}><BuilderIcon name="trash" size={14}/></button>{/if}</div>{/each}{#if adding}<button class="add-element" onclick={()=>drawer='modules'}><BuilderIcon name="plus" size={15}/>{t('Add element','Element hinzufügen')}</button>{/if}</div></details>{/if}
      {#if designing&&element?.module==='posts'}<details class="panel-section posts-query" data-setting-group="post-list" open><summary>{t('Post list','Beitragsliste')}</summary><div class="section-fields"><label>{t('Category','Kategorie')}<select aria-label="List category" value={element.query?.category||''} onchange={e=>setQuery({category:e.currentTarget.value})}><option value="">{t('All categories','Alle Kategorien')}</option>{#each Object.entries(modules.categories||{}) as [slug,name]}<option value={slug}>{name}</option>{/each}</select></label><label>{t('Number of posts','Anzahl der Beiträge')}<input aria-label="List size" type="number" min="1" max="24" value={element.query?.limit||6} onchange={e=>setQuery({limit:Number(e.currentTarget.value)||6})}></label>{#if (modules.fieldDefs||[]).length}<label>{t('Only posts where','Nur Beiträge mit')}<select aria-label="Filter field" value={Object.keys(element.query?.where||{})[0]||''} onchange={e=>setWhere(e.currentTarget.value,'')}><option value="">—</option>{#each modules.fieldDefs as f}<option value={f.key}>{f.label}</option>{/each}</select></label>{#if Object.keys(element.query?.where||{})[0]}<label>{t('equals','ist gleich')}<input aria-label="Filter value" value={Object.values(element.query.where)[0]} onchange={e=>setWhere(Object.keys(element.query.where)[0],e.currentTarget.value)}></label>{/if}<fieldset><legend>{t('Show on each card','Auf jeder Karte anzeigen')}</legend>{#each modules.fieldDefs as f}<label class="check"><input type="checkbox" checked={(element.query?.show||[]).includes(f.key)} onchange={e=>toggleShow(f.key,e.currentTarget.checked)}> {f.label}</label>{/each}</fieldset>{/if}</div></details>{/if}
      {#if slider}<details class="panel-section" data-setting-group="slider" open><summary>{t('Slider content','Slider-Inhalt')}</summary><div class="section-fields"><label>{t('Edit slide','Folie bearbeiten')}<select aria-label="Edit slide" value={sliderIndex(slider)} onchange={e=>selectSlide(slider,e.currentTarget.value)}>{#each slider.children as slide,i}<option value={i}>{t('Slide ','Folie ')}{i+1}</option>{/each}</select></label>{#if designing&&adding}<button onclick={addSlide} disabled={slider.children.length>=12}>{t('Add slide','Folie hinzufügen')}</button><button onclick={removeSlide} disabled={slider.children.length<=1}>{t('Remove slide','Folie entfernen')}</button>{/if}</div></details>{/if}
      {#if chosen&&arranging}<details class="panel-section module-arrange" data-setting-group="arrange"><summary>{t('Arrange & duplicate','Anordnen & duplizieren')}</summary><div class="section-fields"><div class="actions">{#if moving}<button onclick={()=>move(-1)}><BuilderIcon name="arrow-up"/>{t('Move up','Nach oben')}</button><button onclick={()=>move(1)}><BuilderIcon name="arrow-down"/>{t('Move down','Nach unten')}</button>{/if}{#if adding}<button onclick={duplicate}>{t('Duplicate','Duplizieren')}</button><button onclick={remove}>{t('Remove','Entfernen')}</button>{/if}</div>{#if moving}<label>{t('Move into a section or column','In Abschnitt oder Spalte verschieben')}<select aria-label={t('Move block into','Baustein verschieben nach')} value="" onchange={e=>moveInto(e.currentTarget.value)}><option value="">{t('Choose destination…','Ziel auswählen…')}</option>{#each records().filter(r=>container(r.node)&&r.node.id!==chosen.id&&!records(chosen.children||[]).some(child=>child.node.id===r.node.id)) as target}<option value={target.node.id}>{label(target.node)} · {target.node.id.slice(0,8)}</option>{/each}</select></label>{/if}</div></details>{/if}
      {#if chosen?.type==='binding'&&chosen.binding.startsWith('field:')&&canEditPageDetails&&(caps.settings||authoring)&&feature('metadata')}
       {@const outputField=(modules.fieldDefs||[]).find(f=>'field:'+f.key===chosen.binding)}
       {#if outputField}<div class="section-fields"><ContentDetail field={outputField} value={page.fields?.[outputField.key]??''} values={page.fields||{}} options={modules.fieldOptions||{}} {language} contentLocale={page.locale} {mediaAccess} onchange={value=>{snapshot();setField(outputField.key,value);}}/></div>{/if}
      {/if}
      {#if chosen?.type==='locked'}<p class="context">{t('This custom widget retains its original markup and behaviour. Edit its existing integration settings; its code is not rewritten by the builder.','Diese eigene Komponente behält ihr ursprüngliches Markup und Verhalten. Die bisherigen Integrationseinstellungen bleiben zuständig.')}</p>{/if}
      {#if canEditPageDetails}<details class="panel-section page-details" data-setting-group="page-details" open={!chosen}><summary>{detailsLabel}</summary><div class="section-fields">{#if (caps.settings||authoring)&&feature('metadata')}<label>SEO {t('title','Titel')}<input aria-label="SEO title" bind:value={page.seoTitle} maxlength="255" onfocus={snapshot} oninput={change}></label>{#if page.kind==='article'}<label>{t('Category','Kategorie')}<select aria-label="Post category" bind:value={page.category} onfocus={snapshot} onchange={change}>{#each Object.entries(modules.categories||{}).filter(([key])=>String(key).startsWith('event-')===isEvent) as [key,name]}<option value={key}>{typeof name==='object'?name.name||name.label||key:name}</option>{/each}</select></label>{/if}{#if !isEvent}{#each (modules.fieldDefs||[]).filter(d=>detailApplies(d,page)) as field (field.key)}<ContentDetail {field} value={page.fields?.[field.key]??''} values={page.fields||{}} options={modules.fieldOptions||{}} {language} contentLocale={page.locale} {mediaAccess} onchange={value=>{snapshot();setField(field.key,value);}}/>{/each}{/if}{/if}{#if page.kind==='article'&&caps.images}{#if mediaAccess}<button onclick={()=>chooseImage('featured')}>{t('Choose featured image','Beitragsbild auswählen')}</button>{/if}{#if page.featuredImage}<img class="featured" src={page.featuredImage} alt={page.featuredAlt||''}><label>{t('Featured image alternative text','Alternativtext des Beitragsbilds')}<input aria-label="Featured alternative text" bind:value={page.featuredAlt} onfocus={snapshot} oninput={change}></label><button onclick={()=>{snapshot();page.featuredImage='';page.featuredAlt='';changed();}}>{t('Remove featured image','Beitragsbild entfernen')}</button>{/if}{/if}<p><a href={page.path} target="_blank" rel="noopener noreferrer">{t('View published page','Veröffentlichte Seite ansehen')}</a></p></div></details>{/if}
      {#if !chosen&&!canEditPageDetails&&!isTemplate}
       <p class="inspector-hint">{t('Click text, an image or a section in the preview to edit it.','Text, Bild oder Abschnitt in der Vorschau anklicken, um ihn zu bearbeiten.')}</p>
      {/if}
     {/if}
     {/if}
    </div>
   {/key}
  </div>
 </aside></div>
 {/if}
 {#if saveNotice}<div class="save-confirmation" role="region" aria-label={t('Save confirmation','Speicherbestätigung')} aria-live="polite"><span>{saveNotice}</span><a href={noticeUrl} target="_blank" rel="noopener noreferrer">{noticeLabel}</a><button aria-label={t('Dismiss save confirmation','Speicherbestätigung schließen')} onclick={()=>saveNotice=''}>×</button></div>{/if}
 <dialog bind:this={exitDialog} onclose={queueAutosave} class="builder-dialog"><h2>{t('Leave the editor?','Editor verlassen?')}</h2><p>{t('This draft has unsaved changes. Save them before leaving, or leave without saving the remaining changes.','Dieser Entwurf hat ungespeicherte Änderungen. Vor dem Verlassen speichern oder die verbleibenden Änderungen nicht speichern.')}</p>{#if error}<p role="alert">{error}</p>{/if}<div class="dialog-actions"><button onclick={saveAndExit} disabled={busy}>{t('Save draft and exit','Entwurf speichern und verlassen')}</button><button onclick={leaveWithoutSaving} disabled={busy}>{t('Leave without saving','Ohne Speichern verlassen')}</button><button onclick={()=>exitDialog.close()} disabled={busy}>{t('Continue editing','Weiter bearbeiten')}</button></div></dialog>
 <dialog bind:this={layoutDialog} class="builder-dialog"><h2>{t('Save whole page as reusable layout','Ganze Seite als wiederverwendbares Layout speichern')}</h2><p>{t('This saves the current layout and content as an independent starting copy. It does not publish this page or overwrite other pages. Choose it later from the Layout library when creating a page.','Das aktuelle Layout mit Inhalt wird als unabhängige Startvorlage gespeichert. Es wird keine Seite veröffentlicht oder überschrieben. Beim Erstellen neuer Seiten in der Layout-Bibliothek auswählen.')}</p><form onsubmit={e=>{e.preventDefault();savePageLayout();}}><label>{t('Layout name','Layoutname')}<input aria-label="Saved layout name" bind:value={layoutName} required maxlength="100"></label>{#if layoutError}<p role="alert">{layoutError}</p>{/if}<div class="dialog-actions"><button type="submit" disabled={layoutSaving||!layoutName.trim()}>{layoutSaving?t('Saving…','Speichern…'):t('Save layout','Layout speichern')}</button><button type="button" onclick={()=>layoutDialog.close()} disabled={layoutSaving}>{t('Cancel','Abbrechen')}</button></div></form></dialog>
 <dialog bind:this={previewDialog} class="media-dialog preview-dialog"><header><h2>{t('Page preview · current draft','Seitenvorschau · aktueller Entwurf')}</h2><button aria-label="Close page preview" onclick={()=>previewDialog.close()}>×</button></header><iframe title="Clean draft preview" sandbox="allow-same-origin" srcdoc={previewHtml}></iframe></dialog>
 <dialog bind:this={media} class="media-dialog"><header><h2>{t('Image library','Bildbibliothek')}</h2><button onclick={()=>media.close()} aria-label="Close image library">×</button></header>{#if document&&mediaAccess}<iframe bind:this={mediaFrame} title="Builder image library" src="/manage/library/?picker=1"></iframe>{/if}</dialog>
</div>
<style>
.event-metadata{padding:12px 18px 18px;border-bottom:1px solid #ccc;background:#ffffff}.event-metadata h2{font-size:15px;margin:0 0 10px}.event-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px 18px}.event-fields label{margin:0;font-size:12px}.event-fields input{width:100%;margin-top:5px;height:38px}.event-fields small{display:block;color:#555;margin-top:4px}@media(max-width:900px){.event-fields{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:560px){.event-fields{grid-template-columns:1fr}}

.builder{font:14px 'Inter',Arial,sans-serif;color:#111;background:#fff;margin:0}.builder-dialog{max-width:min(560px,90vw);border:1px solid #111;padding:24px;color:#111;background:#fff}.builder-dialog::backdrop{background:#0007}.builder-dialog h2{font-size:20px}.dialog-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:18px}.builder-dialog p{line-height:1.5}.autosave{display:flex;align-items:center;gap:4px;margin:0;font-size:12px}.autosave input{width:auto;margin:0}.builder [draggable=true]{cursor:grab}.builder [draggable=true]:active{cursor:grabbing}button{font:inherit;background:#fff;color:#111;border:1px solid #111;padding:8px 10px;cursor:pointer}button:disabled{opacity:.45;cursor:default}button:hover:not(:disabled){background:#E2F755}button.primary{background:#111;color:#fff}aside h2{font-size:16px;margin:18px 0 12px}aside p{font-size:12px;line-height:1.5}label{display:block;font-size:12px;margin:14px 0 8px}input,textarea,select{box-sizing:border-box;display:block;width:100%;margin-top:5px;padding:8px;color:#111;background:white;border:1px solid #aaa;font:inherit}textarea{min-height:100px;resize:vertical}.tree-row{display:flex;align-items:center}.expand{border:0;padding:4px;background:none}button.node{display:block;flex:1;min-width:0;width:100%;text-align:left;padding:7px;border:0;border-bottom:1px solid #ddd;font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.drop-inside{display:block;width:100%;background:#E2F755;border:1px dashed #111;margin:4px 0;font-size:12px}.drop{border-top:3px solid #111;background:#E2F755}.actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}.error{background:#f5f5f5;color:#111111;padding:12px;border:1px solid #111111;margin:12px}.context{background:#E2F755;padding:10px}.featured{max-width:100%;height:110px;object-fit:cover}.media-dialog{width:min(1100px,94vw);height:85vh;padding:14px;border:1px solid #111;max-width:94vw}.media-dialog header{display:flex;justify-content:space-between}.media-dialog iframe{width:100%;height:calc(100% - 65px);border:0}.media-dialog::backdrop{background:#0008}

.canvas iframe.canvas-ready{visibility:visible}.canvas-loading{position:absolute;inset:0;display:grid;place-items:center;background:#ffffff;color:#333;font-size:14px;z-index:2}.save-split{display:flex;align-items:stretch;position:relative}.save-split>.primary{background:#E2F755;color:#111;min-width:80px;font-weight:650}.save-dropdown{position:relative;border:1px solid #111;border-left:0;background:#E2F755}.save-dropdown>summary{cursor:pointer;list-style:none;padding:10px;min-width:18px;text-align:center}.save-dropdown>summary::-webkit-details-marker{display:none}.save-dropdown-menu{position:absolute;right:0;top:calc(100% + 6px);display:grid;min-width:220px;padding:6px;border:1px solid #111;background:#fff;box-shadow:0 6px 20px #0002;z-index:50}.save-dropdown-menu button,.save-dropdown-menu a{display:block;text-align:left;padding:10px;border:0;font:inherit;color:#111;background:#fff;text-decoration:none}.save-dropdown-menu button:hover,.save-dropdown-menu a:hover{background:#E2F755}.saved-changes-button[aria-disabled=true]{pointer-events:none;opacity:.5}.save-confirmation{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);z-index:2147483500;display:flex;gap:18px;align-items:center;padding:15px 20px;max-width:calc(100vw - 40px);box-sizing:border-box;background:#111;color:#fff;box-shadow:0 5px 25px #0003}.save-confirmation a{color:#E2F755;text-decoration:underline;font-size:13px}.save-confirmation button{border:0;background:transparent;color:#fff;font-size:22px;padding:0 5px}
 @media(max-width:800px){.save-confirmation{width:calc(100vw - 30px);flex-wrap:wrap;gap:8px;bottom:15px}}


.builder{font:14px 'Inter',Arial,sans-serif;color:#111;background:#fff;margin:0}.page-metadata{background:#fff;padding:10px 18px;border-bottom:1px solid #ccc;display:grid;grid-template-columns:minmax(0,1fr) minmax(220px,1fr);column-gap:24px}.page-metadata label{min-width:0;margin:0;font-size:12px}.page-metadata input{font-size:19px;margin-top:3px;padding:7px 9px}.page-metadata label:last-child{grid-column:2;grid-row:1 / 3}.page-metadata .page-description{min-height:64px;height:64px;margin-top:3px;padding:7px;resize:vertical}.permalink{display:flex;align-items:center;gap:6px;min-width:0;font-size:12px}.permalink a{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#111;text-decoration:underline}.permalink button{padding:2px 6px;border:0}.page-metadata [readonly]{background:#fafafa;color:#444}
.canvas-loading{background:#fff}.save-dropdown>summary{display:grid;place-items:center;box-sizing:border-box;min-width:42px;height:100%;padding:5px;font-size:28px;line-height:1;font-weight:800}.expand{font-size:22px;min-width:28px}
 @media(max-width:800px){.page-metadata{grid-template-columns:1fr;padding:8px}.page-metadata label:last-child{grid-column:1;grid-row:auto}}

 .builder :global(details:not(.save-dropdown)>summary){list-style:none;cursor:pointer;display:flex;align-items:center;gap:10px;min-height:30px}
 .builder :global(details:not(.save-dropdown)>summary::-webkit-details-marker){display:none}



 .page-metadata input,.page-metadata .page-description{height:40px!important;min-height:40px!important;max-height:40px!important;box-sizing:border-box;line-height:24px;padding:7px 9px;margin-top:3px;resize:none;overflow:auto;font-size:15px}
 .page-metadata label:last-child{grid-row:1}.permalink{grid-column:1 / -1;grid-row:2;margin-top:5px}.permalink input{width:min(500px,60%);margin:0;height:32px!important;min-height:32px!important}.permalink button{flex:none}
 .permalink .header-category{display:flex;align-items:center;gap:6px;margin:0 0 0 auto;font-size:14px;flex:none}.permalink .header-category select{font-size:12px;padding:3px 6px;margin:0;min-width:0;max-width:185px}
@media(max-width:800px){.page-metadata label:last-child{grid-row:auto}.permalink{grid-row:auto;order:3;flex-wrap:wrap}.permalink .header-category{margin:0;max-width:100%}}




 .event-metadata{box-sizing:border-box;width:100%;border-top:1px solid #ccc}

.empty-canvas-help{position:absolute;z-index:3;top:24px;left:24px;width:min(420px,calc(100% - 48px));box-sizing:border-box;padding:22px;border:1px solid #dddddd;background:#fff;border-radius:8px;box-shadow:0 6px 24px #11111112}.empty-canvas-help strong{font-size:18px}.empty-canvas-help p{font-size:14px;line-height:1.55}.empty-canvas-help>div{display:flex;flex-wrap:wrap;gap:8px}.empty-canvas-help button:first-child{background:#E2F755}
 /* One shared selection workflow for pages, articles and events. */

 .tree-row button.node{white-space:normal;border-radius:4px;padding-block:9px}.tree-row button.node>span{display:block}.tree-row button.node>small{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:11px;color:#666666;margin-top:3px;font-weight:400}


</style>
