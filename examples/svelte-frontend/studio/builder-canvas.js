import {installModuleTools} from './builder-module-tools.js';
// Editor-only placement UI. Never serialized into page content or a published release.
export function installBuilderCanvas(doc,options){
 const moduleTools=installModuleTools(doc,options);
 const win=doc.defaultView;let active=null,raf=0,dead=false,index,positions=[];
 const root=doc.createElement('div');root.dataset.builderGuides='';root.style.cssText='position:fixed;inset:0;pointer-events:none;z-index:2147483645;';doc.body.append(root);
 const empty=doc.createElement('div');empty.dataset.builderEmptyHints='';empty.style.cssText=root.style.cssText;doc.body.append(empty);
 const label=n=>options.label(n);
 const rectFor=id=>doc.querySelector('[data-care-builder-node="'+id+'"]')?.getBoundingClientRect();
 function setActive(element){root.querySelectorAll('[data-active]').forEach(n=>{n.removeAttribute('data-active');n.style.background='transparent';n.style.borderColor='#111';if(n.dataset.builderDropPosition!=='inside')n.lastElementChild.style.opacity='0';});active=element;if(element){element.dataset.active='';element.style.background='#E2F755';element.style.borderColor='#111';element.lastElementChild.style.opacity='1';}}
 function create(spot,rect,text,priority=1){
  if(rect.width<2||rect.bottom<0||rect.top>win.innerHeight)return;
  const unit=1/(options.scale?.()||1),height=spot.position==='inside'?Math.max(20,rect.height):Math.max(12*unit,rect.height);const element=doc.createElement('div');element.dataset.builderDropPosition=spot.position;element.dataset.builderDropTarget=spot.target;
  element.setAttribute('role','group');element.setAttribute('aria-label',text);
  if(spot.position==='before')element.dataset.builderDropBefore=spot.target;
  if(spot.position==='after')element.dataset.builderDropAfter=spot.target;
  if(spot.position==='inside')element.dataset.builderDropInside=spot.target||'root';
  element.style.cssText='position:absolute;box-sizing:border-box;pointer-events:auto;display:flex;align-items:center;justify-content:center;min-height:20px;border:2px dashed #111;color:#111;font:12px/1.3 Inter, Arial, sans-serif;';
  Object.assign(element.style,{left:Math.max(0,rect.left)+'px',top:Math.max(0,spot.position==='inside'?rect.top:rect.top+10-height/2)+'px',width:Math.max(20,Math.min(rect.width,win.innerWidth-rect.left))+'px',height:height+'px',zIndex:String(priority),fontSize:12*unit+'px'});
  if(spot.position!=='inside'){element.style.borderWidth='0';const line=doc.createElement('i');line.style.cssText='position:absolute;left:0;right:0;top:50%;border-top:2px dashed;border-color:inherit;pointer-events:none;';element.append(line);}const badge=doc.createElement('span');badge.textContent=text;badge.style.cssText='position:relative;background:#E2F755;border:1px solid #111;padding:2px 6px;pointer-events:none;max-width:100%;overflow:hidden;white-space:nowrap;';badge.style.opacity=spot.position==='inside'?'1':'0';element.append(badge);
  element.addEventListener('dragover',e=>{e.preventDefault();e.stopPropagation();e.dataTransfer.dropEffect=options.payload()?.kind==='move'?'move':'copy';setActive(element);});
  element.addEventListener('drop',e=>{e.preventDefault();e.stopPropagation();options.drop(spot);});root.append(element);
 }
 function schedule(){if(!raf&&!dead)raf=win.requestAnimationFrame(()=>{raf=0;refresh();});options.position?.();}
 function refresh(){
  if(dead)return;moduleTools.refresh();root.replaceChildren();active=null;const payload=options.payload();index=options.index();
  if(!payload){empty.replaceChildren();return;}empty.replaceChildren();positions=[];const dedupe=new Set();
  for(const record of index.records){const n=record.node;if(n.type==='text'||n.tag==='main')continue;const rect=rectFor(n.id);if(!rect||rect.width<2||rect.height<1)continue;
   if(record.parent&&!options.container(record.parent))continue;
   const parentRect=record.parent?rectFor(record.parent.id):null;
   for(const position of ['before','after']){const spot={target:n.id,position};if(!options.valid(spot,index))continue;
    const y=position==='before'?rect.top:rect.bottom;const left=parentRect?.left??rect.left,width=parentRect?.width??rect.width;const key=[Math.round(y),Math.round(left),Math.round(width)].join(':');if(dedupe.has(key))continue;dedupe.add(key);
    create(spot,{left,top:y-10,width,height:20,bottom:y+10},options.t(position==='before'?'Drop before ':'Drop after ',position==='before'?'Davor ablegen: ':'Danach ablegen: ')+label(n),['h1','h2','h3','h4','h5','h6','p','a','img','blockquote','details','figure'].includes(n.tag)?5:1);positions.push(spot);
   }
   if(options.container(n)&&!n.children?.some(c=>c.type!=='text'||c.text.trim())){
    const spot={target:n.id,position:'inside'};if(options.valid(spot,index))create(spot,rect,options.t('Drop inside ','Hier ablegen: ')+label(n));
   }
  }
  const meaningful=index.records.filter(r=>!r.parent&&r.node.type!=='text');
  if(!meaningful.length||meaningful.length===1&&meaningful[0].node.tag==='main'&&!meaningful[0].node.children?.some(n=>n.type!=='text'||n.text.trim())){
   const spot={target:meaningful[0]?.node.id||'',position:'inside'},main=doc.querySelector('main')||doc.body,r=main.getBoundingClientRect();
   if(options.valid(spot,index))create(spot,{left:r.left+8,top:Math.max(8,r.top+8),width:Math.max(100,r.width-16),height:Math.max(90,Math.min(r.height,180)),bottom:r.bottom},options.t('Drop the first module here','Erstes Modul hier ablegen'));
  }
 }
 function emptyHints(){empty.replaceChildren();if(!options.canArrange?.())return;for(const record of index.records){if(!options.container(record.node)||record.node.children?.some(n=>n.type!=='text'||n.text.trim()))continue; const node=doc.querySelector('[data-care-builder-node="'+record.node.id+'"]');if(!node)continue;if(node.getBoundingClientRect().height<64)node.style.minHeight='64px';const r=node.getBoundingClientRect();if(r.bottom<0||r.top>win.innerHeight||r.width<2)continue;const hint=doc.createElement('div');hint.textContent=options.t('Empty group · drag a module here','Leere Gruppe · Modul hierher ziehen');hint.style.cssText='position:absolute;box-sizing:border-box;border:1px dashed #111;background:#fff;color:#111;font:12px Inter, Arial, sans-serif;display:grid;place-items:center;';Object.assign(hint.style,{left:r.left+'px',top:r.top+'px',width:r.width+'px',height:Math.max(64,r.height)+'px'});empty.append(hint);}}
 const over=e=>{if(!options.payload())return;e.preventDefault();if(e.clientY<35)win.scrollBy(0,-12);else if(e.clientY>win.innerHeight-35)win.scrollBy(0,12);if(e.target.closest('[data-builder-drop-position]'))return;const node=e.target.closest('[data-care-builder-node]');const id=node?.dataset.careBuilderNode;const record=index?.byId.get(id);const r=node?.getBoundingClientRect();const spot=id?{target:id,position:options.container(record?.node)&&(!record.node.children?.length||e.altKey)?'inside':e.clientY<(r.top+r.bottom)/2?'before':'after'}:{target:'',position:'inside'};if(!options.valid(spot,index)){e.dataTransfer.dropEffect='none';setActive(null);return;}e.dataTransfer.dropEffect=options.payload()?.kind==='move'?'move':'copy';const element=root.querySelector('[data-builder-drop-target="'+spot.target+'"][data-builder-drop-position="'+spot.position+'"]');setActive(element);};
 const drop=e=>{if(!options.payload())return;e.preventDefault();const node=e.target.closest('[data-care-builder-node]'),record=index?.byId.get(node?.dataset.careBuilderNode),r=node?.getBoundingClientRect();const spot=active?{target:active.dataset.builderDropTarget,position:active.dataset.builderDropPosition}:record?{target:record.node.id,position:options.container(record.node)&&!record.node.children?.length?'inside':e.clientY<(r.top+r.bottom)/2?'before':'after'}:{target:'',position:'inside'};options.drop(spot);};
 const end=()=>options.end(),escape=e=>{if(e.key==='Escape'){if(options.payload())options.end();else options.escape?.();}};
 doc.addEventListener('dragover',over);doc.addEventListener('drop',drop);doc.addEventListener('dragend',end);doc.addEventListener('keydown',escape);win.addEventListener('scroll',schedule);win.addEventListener('resize',schedule);refresh();
 return {refresh,position:schedule,positionModuleTools:moduleTools.refresh,hideModuleTools:moduleTools.hide,isInteracting:moduleTools.interacting,destroy(){dead=true;moduleTools.destroy();win.cancelAnimationFrame(raf);root.remove();empty.remove();doc.removeEventListener('dragover',over);doc.removeEventListener('drop',drop);doc.removeEventListener('dragend',end);doc.removeEventListener('keydown',escape);win.removeEventListener('scroll',schedule);win.removeEventListener('resize',schedule);}};
}
