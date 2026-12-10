import {moduleRecord} from './builder-tree.js';
// A single hover toolbar. No editor controls are serialized into page content.
export function installModuleTools(doc,options){
 const root=doc.createElement('div');root.dataset.builderModuleToolbars='';root.style.cssText='position:fixed;inset:0;pointer-events:none;z-index:2147483600;';doc.body.append(root);
 let hovered='',bar=null,menu=null,opened=false,hideTimer=0,dead=false;
 function clear(){if(options.payload())return;hovered='';opened=false;bar=null;menu=null;root.replaceChildren();options.idle?.();}
 function deferHide(){clearTimeout(hideTimer);hideTimer=setTimeout(()=>{if(!opened&&!root.matches(':hover'))clear();},400);}
 function resolve(target){const el=target?.closest?.('[data-care-builder-text],[data-care-builder-node]');return el?moduleRecord(options.index(),el.dataset.careBuilderText||el.dataset.careBuilderNode):null;}
 function build(node){
  root.replaceChildren();const arranging=options.canArrange(),image=node.tag==='img',locked=node.type==='locked';
  bar=doc.createElement('div');bar.dataset.builderModuleTools=node.id;bar.role='toolbar';bar.setAttribute('aria-label',options.t('Module tools: ','Modulwerkzeuge: ')+options.label(node));
  bar.style.cssText='position:absolute;box-sizing:border-box;pointer-events:auto;background:#E2F755;color:#111;border:1px solid #111;padding:3px;box-shadow:0 2px 6px #0002;';
  const row=doc.createElement('div');row.dataset.builderPrimaryTools='';row.style.cssText='display:flex;align-items:center;gap:3px;';bar.append(row);
  menu=doc.createElement('div');menu.dataset.builderMoreMenu='';menu.role='menu';menu.hidden=true;menu.style.cssText='position:absolute;left:0;top:calc(100% + 3px);min-width:170px;padding:5px;background:#fff;border:1px solid #111;box-shadow:0 4px 12px #0003;';bar.append(menu);
  function button(parent,cmd,text,title){const b=doc.createElement('button');b.type='button';b.textContent=text;b.title=title;b.dataset.builderTool=cmd;b.setAttribute('aria-label',title);b.style.cssText='box-sizing:border-box;border:1px solid #111;color:#111;background:#E2F755;padding:3px;cursor:pointer;line-height:1.2;';
   b.addEventListener('mousedown',e=>{e.stopPropagation();if(cmd!=='drag')e.preventDefault();});
   if(parent===menu){b.role='menuitem';b.style.cssText+='display:block;width:100%;text-align:left;background:#fff;padding:7px;';}
   if(cmd==='drag'){b.draggable=true;b.style.cursor='grab';b.addEventListener('dragstart',e=>{opened=false;menu.hidden=true;options.start(e,{kind:'move',id:node.id});});b.addEventListener('dragend',options.end);}
   else b.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();if(cmd==='more'){opened=!opened;menu.hidden=!opened;b.setAttribute('aria-expanded',String(opened));}else{opened=false;menu.hidden=true;options.action(node.id,cmd);}});
   parent.append(b);return b;
  }
  if(arranging&&!locked&&!image)button(row,'drag','⠿',options.t('Drag module','Modul ziehen'));
  button(row,'select','⚙',options.t('Module settings','Moduleinstellungen'));
  if(image&&options.permissions().images)button(row,'image','✎',options.t('Replace image','Bild ersetzen'));
  const more=button(row,'more','⋯',options.t('More module actions','Weitere Modulaktionen'));more.setAttribute('aria-haspopup','menu');more.setAttribute('aria-expanded','false');
  if((options.canModules?.()??arranging)&&!locked)button(menu,'duplicate',options.t('Duplicate','Duplizieren'),options.t('Duplicate module','Modul duplizieren'));
  if(arranging&&!locked){button(menu,'up',options.t('Move up','Nach oben'),options.t('Move module up','Modul nach oben'));button(menu,'down',options.t('Move down','Nach unten'),options.t('Move module down','Modul nach unten'));}
  if(options.permissions().design&&!locked)button(menu,'spacing',options.t('Spacing','Abstände'),options.t('Module spacing','Modulabstände'));
  if((options.canModules?.()??arranging)&&!locked)button(menu,'remove',options.t('Remove','Entfernen'),options.t('Remove module','Modul entfernen'));
  if(!menu.children.length)more.remove();
  bar.addEventListener('pointerenter',()=>clearTimeout(hideTimer));bar.addEventListener('pointerleave',deferHide);root.append(bar);
 }
 function refresh(){
  if(dead||!doc.defaultView||options.payload()||!hovered)return;const node=moduleRecord(options.index(),hovered)?.node,el=doc.querySelector('[data-care-builder-node="'+hovered+'"]');
  if(!node||!el){clear();return;}const r=el.getBoundingClientRect();if(r.bottom<0||r.top>doc.defaultView.innerHeight||r.width<1){clear();return;}
  if(!bar||bar.dataset.builderModuleTools!==hovered)build(node);
  const unit=1/(options.scale?.()||1);for(const b of bar.querySelectorAll('button')){b.style.fontSize=13*unit+'px';if(b.parentElement.dataset.builderPrimaryTools!==undefined){b.style.minWidth=26*unit+'px';b.style.minHeight=26*unit+'px';}}
  const width=bar.getBoundingClientRect().width,height=bar.getBoundingClientRect().height;
  Object.assign(bar.style,{left:Math.max(3,Math.min(r.right-width-3*unit,doc.defaultView.innerWidth-width-3))+'px',top:Math.max(3,r.top+2*unit)+'px'});
 }
 const over=e=>{if(options.payload()||root.contains(e.target))return;if(bar){const br=bar.getBoundingClientRect();const el=doc.querySelector('[data-care-builder-node="'+hovered+'"]'),nr=el?.getBoundingClientRect();if(nr&&e.clientX>=br.left&&e.clientX<=br.right&&e.clientY>=br.bottom&&e.clientY<=nr.top+3)return;}const record=resolve(e.target);if(!record||record.node.tag==='main'){deferHide();return;}clearTimeout(hideTimer);if(hovered!==record.node.id){hovered=record.node.id;opened=false;bar=null;}refresh();if(!opened)options.idle?.();};
 const down=e=>{if(!root.contains(e.target)&&opened){opened=false;if(menu)menu.hidden=true;}};
 const leave=()=>deferHide();doc.addEventListener('pointermove',over);doc.addEventListener('focusin',over);doc.addEventListener('pointerdown',down);doc.addEventListener('pointerleave',leave);
 // A pointer left over the toolbar must not freeze edits made in the inspector.
 return {refresh,hide:clear,interacting:()=>opened||!!(doc.hasFocus()&&bar?.matches(':hover')),destroy(){dead=true;clearTimeout(hideTimer);root.remove();doc.removeEventListener('pointermove',over);doc.removeEventListener('focusin',over);doc.removeEventListener('pointerdown',down);doc.removeEventListener('pointerleave',leave);}};
}
