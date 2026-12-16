(() => {
 'use strict';
 const configElement=document.getElementById('care-menu-config');if(!configElement)return;
 const config=JSON.parse(configElement.textContent),text=(en,de)=>globalThis.CareAdminI18n?.text(en,de)??en;
 const form=document.querySelector('[data-menu-form]'),list=form?.querySelector('[data-menu-items]'),feedback=document.querySelector('[data-menu-feedback]');
 let dirty=false,saving=false,bulk=false,drag=null,undo=[];
 const rows=()=>list?[...list.querySelectorAll(':scope>[data-menu-item]')]:[];
 const depth=row=>Number(row.querySelector('[data-item-depth]').value);
 const id=row=>row.querySelector('[data-item-id]').value;
 const title=row=>row.querySelector('[data-menu-title]').value.trim()||text('Menu item','Menüpunkt');
 const branch=row=>{const all=rows(),start=all.indexOf(row),result=[row];for(let n=start+1;n<all.length&&depth(all[n])>depth(row);n++)result.push(all[n]);return result;};
 const setDepth=(row,value)=>{row.querySelector('[data-item-depth]').value=value;row.style.setProperty('--menu-depth',value);row.querySelector('[data-menu-sub]').hidden=value===0;};
 let feedbackTimer;
 const mountFeedback=target=>{const host=target?.querySelector('.menu-save-bar,.menu-actions')||document.querySelector('.menu-save-bar,.menu-actions');if(host)host.append(feedback);};
 const notify=(message,error=false,target=form)=>{clearTimeout(feedbackTimer);mountFeedback(target);feedback.hidden=false;feedback.textContent=message;feedback.setAttribute('role',error?'alert':'status');if(!error)feedbackTimer=setTimeout(()=>feedback.hidden=true,4000);};

 function data(row){const out={};for(const input of row.querySelectorAll('[name]')){const key=input.name.match(/\[([^\]]+)\]$/)[1];out[key]=input.type==='checkbox'?input.checked:input.value;}return out;}
 function snapshot(){undo.push(rows().map(data));if(undo.length>30)undo.shift();}
 function make(item){const row=document.querySelector('[data-menu-template]').content.firstElementChild.cloneNode(true);for(const input of row.querySelectorAll('[name]')){const key=input.name.match(/\[([^\]]+)\]$/)[1];if(input.type==='checkbox')input.checked=item[key]===true||item[key]==='1';else input.value=item[key]??'';}row.querySelector('[data-item-id]').value=item.id||'item-'+crypto.randomUUID();row.querySelector('[data-item-url]').readOnly=item.type!=='custom';row.querySelector('[data-menu-label]').textContent=item.title;row.querySelector('[data-menu-original]').textContent=item.url;row.querySelector('[data-menu-original]').href=item.url;row.querySelector('.menu-item-type').textContent=({page:text('Content','Inhalt'),custom:text('Custom link','Individueller Link'),category:text('Category','Kategorie'),'event-category':text('Event category','Veranstaltungskategorie')})[item.type];setDepth(row,Number(item.depth)||0);return row;}
 function refresh(){if(!form)return;const all=rows(),parents=[];
  all.forEach((row,index)=>{for(const input of row.querySelectorAll('[name]'))input.name=input.name.replace(/^items\[[^\]]+\]/,'items['+index+']');
   const d=depth(row);row.querySelector('[data-menu-label]').textContent=title(row);setDepth(row,d);
   const fields=row.querySelector('.menu-item-fields');fields.id='menu-fields-'+id(row);row.querySelector('[data-menu-details]').setAttribute('aria-controls',fields.id);
   const selectedParent=d>0?parents[d-1]:null;parents[d]=row;parents.length=d+1;
   const subtree=branch(row),height=Math.max(...subtree.map(depth))-d,parentSelect=row.querySelector('[data-menu-parent]'),empty=parentSelect.options[0].textContent;
   parentSelect.replaceChildren(new Option(empty,''));for(const candidate of all)if(!subtree.includes(candidate)&&depth(candidate)+1+height<=config.maxDepth)parentSelect.add(new Option('— '.repeat(depth(candidate))+title(candidate),id(candidate)));parentSelect.value=selectedParent?id(selectedParent):'';
   const position=row.querySelector('[data-menu-position]');position.replaceChildren();all.forEach((other,n)=>{if(!subtree.includes(other)||other===row)position.add(new Option(String(n+1),id(other)));});position.value=id(row);
   row.querySelector('[data-item-selected]').hidden=!bulk;row.querySelector('[data-menu-outdent]').disabled=d===0;row.querySelector('[data-menu-indent]').disabled=!sibling(row,-1)||d+height>=config.maxDepth;
   row.querySelector('[data-menu-up]').disabled=!sibling(row,-1);row.querySelector('[data-menu-down]').disabled=!sibling(row,1);
  });
  document.querySelector('[data-menu-count]').textContent=all.length+' / '+config.maxItems+' '+text('items','Einträge');document.querySelector('[data-menu-empty]').hidden=!!all.length;document.querySelector('[data-menu-undo]').disabled=!undo.length;
  document.querySelector('[data-menu-remove-selected]').hidden=!bulk;document.querySelectorAll('[data-source-add],[data-add-custom]').forEach(button=>button.disabled=all.length>=config.maxItems);
 }
 function changed(){dirty=true;refresh();}
 function move(block,before,newDepth){if(block.includes(before))return;const delta=newDepth-depth(block[0]);const fragment=document.createDocumentFragment();for(const row of block){setDepth(row,depth(row)+delta);fragment.append(row);}list.insertBefore(fragment,before);changed();}
 function sibling(row,direction){const all=rows(),d=depth(row),part=branch(row);let index=direction<0?all.indexOf(row)-1:all.indexOf(row)+part.length;for(;index>=0&&index<all.length;index+=direction){if(depth(all[index])<d)return null;if(depth(all[index])===d)return all[index];}return null;}
 function expand(row,open){row.querySelector('.menu-item-fields').hidden=!open;row.querySelector('[data-menu-details]').setAttribute('aria-expanded',String(open));}
 function add(items){const room=config.maxItems-rows().length;if(!room)return; snapshot();for(const item of items.slice(0,room))list.append(make({...item,depth:0}));changed();rows().at(-1)?.querySelector('[data-menu-details]').focus();}
 function sourceFilter(panel,mode){panel.dataset.mode=mode;const search=panel.querySelector('[data-source-search]');search.hidden=mode!=='search';if(mode==='search')search.focus();const term=search.value.toLocaleLowerCase();const group=panel.dataset.sourceGroup,items=config.sources[group]||[];
  const sorted=items.map((item,index)=>({item,index})).sort((a,b)=>mode==='recent'?((group==='categories'||group==='event-categories')?(b.item.count||0)-(a.item.count||0):String(b.item.date).localeCompare(String(a.item.date))):a.item.title.localeCompare(b.item.title));const recent=new Set(sorted.slice(0,10).map(i=>i.index));const choices=[...panel.querySelectorAll('[data-source-choice]')];for(const entry of sorted)panel.querySelector('.menu-source-list').append(choices[entry.index]);
  for(const label of panel.querySelectorAll('[data-source-choice]')){const index=Number(label.dataset.sourceIndex),item=items[index];label.hidden=mode==='recent'?!recent.has(index):mode==='search'&&!((item.title+' '+item.url).toLocaleLowerCase().includes(term));}
  for(const tab of panel.querySelectorAll('[data-source-tab]'))tab.setAttribute('aria-selected',String(tab.dataset.sourceTab===mode));panel.querySelector('[data-source-all]').checked=false;
 }
 document.querySelector('[data-new-menu]')?.addEventListener('click',()=>{const panel=document.querySelector('[data-menu-create]');panel.hidden=false;panel.querySelector('[name=name]').focus();});
 document.querySelector('[data-cancel-new-menu]')?.addEventListener('click',()=>document.querySelector('[data-menu-create]').hidden=true);
 document.querySelector('[data-delete-menu]')?.addEventListener('click',()=>document.querySelector('[data-menu-delete]').requestSubmit());
 for(const panel of document.querySelectorAll('[data-source-group]')){
  if(panel.dataset.sourceGroup==='custom')continue;sourceFilter(panel,'recent');
  panel.addEventListener('click',event=>{const tab=event.target.closest('[data-source-tab]');if(tab)sourceFilter(panel,tab.dataset.sourceTab);if(event.target.closest('[data-source-add]')){const items=config.sources[panel.dataset.sourceGroup];add([...panel.querySelectorAll('[data-source-choice] input:checked')].map(input=>({...items[Number(input.value)]})));panel.querySelectorAll('input[type=checkbox]').forEach(box=>box.checked=false);}});
  panel.querySelector('[data-source-search]').addEventListener('input',()=>sourceFilter(panel,'search'));
  panel.querySelector('[data-source-all]').addEventListener('change',event=>panel.querySelectorAll('[data-source-choice]:not([hidden]) input').forEach(box=>box.checked=event.target.checked));
 }
 document.querySelector('[data-add-custom]')?.addEventListener('click',()=>{const url=document.querySelector('[data-custom-url]'),label=document.querySelector('[data-custom-title]');if(!url.value.trim()||!label.value.trim()){(url.value.trim()?label:url).focus();notify(text('Enter a URL and link text.','Geben Sie eine URL und einen Linktext ein.'),true);return;}add([{type:'custom',ref:'',url:url.value.trim(),title:label.value.trim()}]);url.value=label.value='';});
 if(form){
  refresh();form.addEventListener('invalid',event=>{const row=event.target.closest('[data-menu-item]');if(row)expand(row,true);},true);
  form.addEventListener('input',event=>{dirty=true;if(event.target.matches('[data-menu-title]'))refresh();});
  form.addEventListener('change',event=>{dirty=true;const row=event.target.closest('[data-menu-item]');if(!row)return;
   if(event.target.matches('[data-menu-parent]')){const parent=rows().find(r=>id(r)===event.target.value);snapshot();move(branch(row),parent?branch(parent).at(-1).nextElementSibling:null,parent?depth(parent)+1:0);}
   if(event.target.matches('[data-menu-position]')){const before=rows().find(r=>id(r)===event.target.value);if(before&&before!==row){snapshot();const prev=before.previousElementSibling;move(branch(row),before,Math.min(depth(row),prev?depth(prev)+1:0));}}
  });
  form.addEventListener('click',event=>{
   if(event.target.closest('[data-menu-undo]')){const items=undo.pop();if(items){list.replaceChildren(...items.map(make));changed();}return;}
   if(event.target.closest('[data-menu-remove-selected]')){snapshot();const removed=new Set();for(const row of rows())if(row.querySelector('[data-item-selected]').checked)branch(row).forEach(item=>removed.add(item));removed.forEach(row=>row.remove());changed();return;}
   const row=event.target.closest('[data-menu-item]');if(!row)return;
   if(event.target.closest('[data-menu-details]')){expand(row,row.querySelector('.menu-item-fields').hidden);return;}
   if(event.target.closest('[data-menu-remove]')){snapshot();branch(row).forEach(item=>item.remove());changed();return;}
   if(event.target.closest('[data-menu-up]')){const target=sibling(row,-1);if(target){snapshot();move(branch(row),target,depth(row));}}
   if(event.target.closest('[data-menu-down]')){const target=sibling(row,1);if(target){snapshot();move(branch(row),branch(target).at(-1).nextElementSibling,depth(row));}}
   if(event.target.closest('[data-menu-indent]')){const target=sibling(row,-1),part=branch(row);if(target&&Math.max(...part.map(depth))<config.maxDepth){snapshot();move(part,row.nextElementSibling===null?null:part.at(-1).nextElementSibling,depth(row)+1);}}
   if(event.target.closest('[data-menu-outdent]')){const all=rows(),d=depth(row);const parent=all.slice(0,all.indexOf(row)).reverse().find(item=>depth(item)===d-1);if(parent){snapshot();move(branch(row),branch(parent).at(-1).nextElementSibling,d-1);}}
  });
  form.querySelector('[data-menu-bulk]').addEventListener('change',event=>{bulk=event.target.checked;refresh();});
  const marker=document.createElement('div');marker.className='menu-drop-marker';
  let frame=0,pending=null;
  function updateDrop(){if(!drag?.active)return;
   const all=rows().filter(row=>!drag.block.includes(row)),rtl=getComputedStyle(list).direction==='rtl';
   let at=all.findIndex(row=>{const box=row.querySelector('.menu-item-bar').getBoundingClientRect();return drag.y<box.top+box.height/2;});if(at<0)at=all.length;
   const height=Math.max(...drag.block.map(depth))-drag.depth;
   let desired=Math.max(0,Math.min(config.maxDepth-height,drag.depth+Math.round((drag.x-drag.startX)*(rtl?-1:1)/28)));
   desired=Math.min(desired,at?depth(all[at-1])+1:0);
   // Outdenting lands after the previous parent's children rather than taking ownership of them.
   while(at<all.length&&depth(all[at])>desired)at++;
   const before=all[at]||null,previous=all[at-1];desired=Math.min(desired,previous?depth(previous)+1:0);
   const box=list.getBoundingClientRect(),edge=before?before.getBoundingClientRect().top:(all.at(-1)?.getBoundingClientRect().bottom??box.top)+5;
   drag.before=before;drag.nextDepth=desired;drag.valid=true;
   marker.style.top=(edge-box.top+list.scrollTop-5)+'px';marker.style.insetInlineStart=(desired*28)+'px';
   drag.ghost.style.left=Math.max(8,Math.min(innerWidth-drag.ghost.offsetWidth-8,drag.x+16))+'px';drag.ghost.style.top=Math.max(8,Math.min(innerHeight-48,drag.y+16))+'px';
  }
  function animate(){if(!drag?.active)return;const top=(document.querySelector('.cms-toolbar')?.getBoundingClientRect().bottom||0)+40,bottom=innerHeight-65;
   const speed=drag.y<top?-Math.min(18,(top-drag.y)/3):drag.y>bottom?Math.min(18,(drag.y-bottom)/3):0;
   if(speed)window.scrollBy(0,speed);updateDrop();frame=requestAnimationFrame(animate);
  }
  function finish(commit){if(!pending)return;const current=drag,handle=pending.handle,pointerId=pending.pointerId;cancelAnimationFrame(frame);
   if(current?.active){current.block.forEach(row=>row.classList.remove('is-dragging'));marker.remove();current.ghost.remove();list.classList.remove('is-menu-sorting');document.body.classList.remove('care-menu-dragging');
    if(commit&&current.valid){snapshot();move(current.block,current.before,current.nextDepth);document.querySelector('[data-menu-announcement]').textContent=text('Menu order updated.','Menüreihenfolge aktualisiert.');}
   }
   pending=null;drag=null;if(handle.hasPointerCapture?.(pointerId))handle.releasePointerCapture(pointerId);handle.focus({preventScroll:true});
  }
  list.addEventListener('dragstart',event=>event.preventDefault());
  list.addEventListener('pointerdown',event=>{const handle=event.target.closest('[data-menu-drag]');if(!handle||event.button!==0||pending)return;
   event.preventDefault();handle.focus({preventScroll:true});pending={handle,row:handle.closest('[data-menu-item]'),x:event.clientX,y:event.clientY,pointerId:event.pointerId};handle.setPointerCapture(event.pointerId);
  });
  list.addEventListener('pointermove',event=>{if(!pending||event.pointerId!==pending.pointerId)return;
   if(!drag){if(Math.hypot(event.clientX-pending.x,event.clientY-pending.y)<5)return;
    const block=branch(pending.row),ghost=document.createElement('div');ghost.className='menu-drag-ghost';ghost.textContent=title(pending.row);document.body.append(ghost);
    drag={active:true,row:pending.row,block,depth:depth(pending.row),startX:pending.x,x:event.clientX,y:event.clientY,pointerId:event.pointerId,ghost};
    block.forEach(row=>row.classList.add('is-dragging'));list.classList.add('is-menu-sorting');document.body.classList.add('care-menu-dragging');list.append(marker);frame=requestAnimationFrame(animate);
   }
   drag.x=event.clientX;drag.y=event.clientY;updateDrop();event.preventDefault();
  });
  list.addEventListener('pointerup',event=>{if(event.pointerId===pending?.pointerId)finish(true);});
  list.addEventListener('pointercancel',()=>finish(false));
  list.addEventListener('lostpointercapture',()=>finish(false));
  document.addEventListener('keydown',event=>{if(event.key==='Escape'&&pending){finish(false);event.preventDefault();}});

 }
 const pageSelect=document.querySelector('[data-page-assignment]');
 function pageLocations(){if(!pageSelect)return;const locale=pageSelect.selectedOptions[0]?.dataset.locale;for(const select of document.querySelectorAll('[data-page-menu-select]')){select.disabled=!locale;for(const option of select.options)if(option.value)option.hidden=option.disabled=option.dataset.locale!==locale;const slot=select.name.match(/\[([^\]]+)\]/)[1];select.value=config.pages[pageSelect.value]?.[slot]||'';}}
 pageSelect?.addEventListener('change',pageLocations);pageLocations();
 document.querySelector('[data-menu-selector]')?.addEventListener('submit',async event=>{if(!dirty)return;event.preventDefault();if(await globalThis.CareConfirm(text('Discard unsaved menu changes?','Ungespeicherte Menüänderungen verwerfen?'))){dirty=false;location.assign('?menu='+encodeURIComponent(event.target.elements.menu.value));}});
 document.querySelectorAll('.menu-screen-tabs a').forEach(link=>link.addEventListener('click',async event=>{if(!dirty)return;event.preventDefault();if(await globalThis.CareConfirm(text('Discard unsaved menu changes?','Ungespeicherte Menüänderungen verwerfen?'))){dirty=false;location.assign(link.href);}}));
 const save=async event=>{event.preventDefault();if(saving)return;const target=event.target;if(target!==form&&dirty&&!target.matches('[data-menu-delete]')&&!await globalThis.CareConfirm(text('Discard unsaved menu changes?','Ungespeicherte Menüänderungen verwerfen?')))return;saving=true;
  const submit=target.querySelector('[type=submit]');if(submit)submit.disabled=true;
  try{const payload=new FormData(target);if(target===form){for(const key of [...payload.keys()])if(key.startsWith('items['))payload.delete(key);payload.set('items_json',JSON.stringify(rows().map(row=>{const item=data(row);item.new_tab=item.new_tab?'1':'';item.button=item.button?'1':'';return item;})));}const response=await fetch(location.pathname,{method:'POST',credentials:'same-origin',headers:{Accept:'application/json'},body:payload});const result=await response.json();if(!response.ok)throw new Error(result.error||text('Could not save menu settings.','Menü-Einstellungen konnten nicht gespeichert werden.'));
   document.querySelectorAll('input[name=version]').forEach(input=>input.value=result.version);dirty=false;notify(text('Menu settings saved.','Menü-Einstellungen gespeichert.'),false,target);if(target!==form)location.assign(result.url);
  }catch(error){notify(error.message,true,target);}finally{saving=false;if(submit)submit.disabled=false;}
 };
 form?.addEventListener('submit',save);document.querySelectorAll('[data-navigation-operation]').forEach(target=>target.addEventListener('submit',save));
 mountFeedback(form);if(!feedback.hidden)feedbackTimer=setTimeout(()=>feedback.hidden=true,4000);
 document.documentElement.dataset.careMenuReady='true';
 window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
})();
