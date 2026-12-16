import {moduleRecord} from './builder-tree.js';
// A single hover toolbar. No editor controls are serialized into page content.
export function installModuleTools(doc,options){
 const root=doc.createElement('div');root.dataset.builderModuleToolbars='';root.style.cssText='position:fixed;inset:0;overflow:hidden;pointer-events:none;z-index:2147483600;';doc.body.append(root);
 let hovered='',bar=null,menu=null,outline=null,opened=false,hideTimer=0,dead=false;
 function clear(){if(options.payload())return;hovered='';opened=false;bar=null;menu=null;outline=null;root.replaceChildren();options.idle?.();}
 function deferHide(){clearTimeout(hideTimer);hideTimer=setTimeout(()=>{if(!opened&&!root.matches(':hover'))clear();},400);}
 function resolve(target){const el=target?.closest?.('[data-care-builder-text],[data-care-builder-node]');return el?moduleRecord(options.index(),el.dataset.careBuilderText||el.dataset.careBuilderNode):null;}
 function build(node){
  root.replaceChildren();outline=doc.createElement('div');outline.dataset.builderHoverOutline=node.id;outline.style.cssText='position:absolute;box-sizing:border-box;border:1px solid #111;pointer-events:none;';root.append(outline);const hoverStyle=doc.createElement('style');hoverStyle.textContent='[data-care-builder-selected]{outline:none!important}';root.append(hoverStyle);const arranging=options.canArrange(),image=node.tag==='img',locked=node.type==='locked';
  bar=doc.createElement('div');bar.dataset.builderModuleTools=node.id;bar.role='toolbar';bar.setAttribute('aria-label',options.t("Block tools: ","Baustein-Werkzeuge: ")+options.label(node));
  bar.style.cssText='position:absolute;box-sizing:border-box;pointer-events:auto;background:#fff;color:#111;border:1px solid #111;padding:3px;';
  const row=doc.createElement('div');row.dataset.builderPrimaryTools='';row.style.cssText='display:flex;align-items:center;gap:3px;';bar.append(row);const caption=doc.createElement('span');caption.dataset.builderToolLabel='';caption.textContent=options.label(node);caption.style.cssText='max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;padding:0 6px;font:600 11px/1.3 Inter,Arial,sans-serif;';row.append(caption);
  menu=doc.createElement('div');menu.dataset.builderMoreMenu='';menu.role='menu';menu.hidden=true;menu.style.cssText='position:absolute;left:0;top:calc(100% + 3px);min-width:170px;padding:5px;background:#fff;border:1px solid #111;box-shadow:none;';bar.append(menu);
  function button(parent,cmd,text,title){const b=doc.createElement('button');b.type='button';b.textContent=text;b.title=title;b.dataset.builderTool=cmd;b.setAttribute('aria-label',title);b.style.cssText='box-sizing:border-box;border:1px solid #111;color:#111;background:#fff;padding:3px;cursor:pointer;line-height:1.2;';
   const icons={drag:'<circle cx="8" cy="5" r="1"/><circle cx="16" cy="5" r="1"/><circle cx="8" cy="12" r="1"/><circle cx="16" cy="12" r="1"/><circle cx="8" cy="19" r="1"/><circle cx="16" cy="19" r="1"/>',select:'<path d="m10 3-.6 2.2-1.6.9-2.2-.6-2 3.4 1.6 1.6v1.9l-1.6 1.6 2 3.4 2.2-.6 1.6.9.6 2.3h4l.6-2.3 1.6-.9 2.2.6 2-3.4-1.6-1.6v-1.9l1.6-1.6-2-3.4-2.2.6-1.6-.9L14 3Z"/><circle cx="12" cy="11.5" r="3"/>',remove:'<path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>',duplicate:'<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',image:'<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 6-6 4 4 3-3 5 5"/>',more:'<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>'};
   if(parent===row&&icons[cmd]){b.innerHTML='<svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'+icons[cmd]+'</svg>';b.style.cssText+='display:grid;place-items:center;border-color:transparent;border-radius:0;padding:5px;';}
   b.addEventListener('mousedown',e=>{e.stopPropagation();if(cmd!=='drag')e.preventDefault();});
   if(parent===menu){b.role='menuitem';b.style.cssText+='display:block;width:100%;text-align:left;background:#fff;padding:7px;';}
   if(cmd==='drag'){b.draggable=true;b.style.cursor='grab';b.addEventListener('dragstart',e=>{opened=false;menu.hidden=true;options.start(e,{kind:'move',id:node.id});});b.addEventListener('dragend',options.end);}
   else b.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();if(cmd==='more'){opened=!opened;menu.hidden=!opened;b.setAttribute('aria-expanded',String(opened));refresh();}else{opened=false;menu.hidden=true;options.action(node.id,cmd);}});
   parent.append(b);return b;
  }
  if(arranging&&!locked&&!image)button(row,'drag','⠿',options.t("Drag block","Baustein ziehen"));
  button(row,'select','⚙',options.t("Block settings","Baustein-Einstellungen"));
  if(image&&options.permissions().images)button(row,'image','✎',options.t('Replace image','Bild ersetzen'));
  if((options.canModules?.()??arranging)&&!locked)button(row,'duplicate',options.t('Duplicate','Duplizieren'),options.t("Duplicate block","Baustein duplizieren"));
  if((options.canModules?.()??arranging)&&!locked)button(row,'remove','',options.t("Delete block","Baustein löschen"));
  const more=button(row,'more','⋯',options.t("More block actions","Weitere Baustein-Aktionen"));more.setAttribute('aria-haspopup','menu');more.setAttribute('aria-expanded','false');
  if(arranging&&!locked){button(menu,'up',options.t('Move up','Nach oben'),options.t("Move block up","Baustein nach oben"));button(menu,'down',options.t('Move down','Nach unten'),options.t("Move block down","Baustein nach unten"));}
  if(options.index().byId.get(node.id)?.parent)button(menu,'parent',options.t('Select containing group','Umgebende Gruppe auswählen'),options.t('Select containing group','Umgebende Gruppe auswählen'));
  if(options.permissions().design&&!locked)button(menu,'spacing',options.t('Spacing','Abstände'),options.t("Block spacing","Baustein-Abstände"));
  if(!menu.children.length)more.remove();
  bar.addEventListener('pointerenter',()=>clearTimeout(hideTimer));bar.addEventListener('pointerleave',deferHide);root.append(bar);
 }
 function refresh(){
  if(options.showTools?.()===false){clear();return;}if(dead||!doc.defaultView||options.payload()||!hovered)return;const node=moduleRecord(options.index(),hovered)?.node,el=doc.querySelector('[data-care-builder-node="'+hovered+'"]');
  if(!node||!el){clear();return;}const r=el.getBoundingClientRect();if(r.bottom<0||r.top>doc.defaultView.innerHeight||r.width<1){clear();return;}
  if(!bar||bar.dataset.builderModuleTools!==hovered)build(node);
  Object.assign(outline.style,{left:r.left+'px',top:r.top+'px',width:r.width+'px',height:r.height+'px'});
  const unit=1/(options.scale?.()||1);for(const b of bar.querySelectorAll('button')){b.style.fontSize=13*unit+'px';if(b.parentElement.dataset.builderPrimaryTools!==undefined){b.style.minWidth=26*unit+'px';b.style.minHeight=26*unit+'px';}}
  const width=bar.getBoundingClientRect().width,height=bar.getBoundingClientRect().height;
  const gap=6*unit,above=r.top-height-gap,below=r.bottom+gap;
  const top=above>=3?above:below+height<=doc.defaultView.innerHeight-3?below:3;
  Object.assign(bar.style,{left:Math.max(3,Math.min(r.right-width-3*unit,doc.defaultView.innerWidth-width-3))+'px',top:top+'px'});
  if(opened){const mr=menu.getBoundingClientRect();menu.style.left=Math.min(0,doc.defaultView.innerWidth-6-parseFloat(bar.style.left)-mr.width)+'px';menu.style.maxHeight=Math.max(80,doc.defaultView.innerHeight-16)+'px';menu.style.overflowY='auto';menu.style.top=top+height+mr.height+6>doc.defaultView.innerHeight&&top>mr.height+6?(-mr.height-4)+'px':'calc(100% + 3px)';}
 }
 const over=e=>{if(options.payload()||root.contains(e.target))return;if(bar){const br=bar.getBoundingClientRect();const el=doc.querySelector('[data-care-builder-node="'+hovered+'"]'),nr=el?.getBoundingClientRect();if(nr&&e.clientX>=br.left&&e.clientX<=br.right&&((e.clientY>=br.bottom&&e.clientY<=nr.top+3)||(e.clientY>=nr.bottom-3&&e.clientY<=br.top)))return;}const record=resolve(e.target);if(!record||record.node.tag==='main'){deferHide();return;}clearTimeout(hideTimer);if(hovered!==record.node.id){hovered=record.node.id;opened=false;bar=null;}refresh();if(!opened)options.idle?.();};
 const down=e=>{if(!root.contains(e.target)&&opened){opened=false;if(menu)menu.hidden=true;}};
 const key=e=>{if(e.key==='Escape'&&opened){e.preventDefault();e.stopPropagation();opened=false;menu.hidden=true;const more=bar.querySelector('[data-builder-tool=more]');more?.setAttribute('aria-expanded','false');more?.focus({preventScroll:true});}};root.addEventListener('keydown',key);
 const leave=()=>deferHide();doc.addEventListener('pointermove',over);doc.addEventListener('focusin',over);doc.addEventListener('pointerdown',down);doc.addEventListener('pointerleave',leave);
 // A pointer left over the toolbar must not freeze edits made in the inspector.
 return {refresh,hide:clear,interacting:()=>opened||!!(doc.hasFocus()&&bar?.matches(':hover')),destroy(){dead=true;clearTimeout(hideTimer);root.remove();doc.removeEventListener('pointermove',over);doc.removeEventListener('focusin',over);doc.removeEventListener('pointerdown',down);doc.removeEventListener('pointerleave',leave);}};
}
