(()=>{
const form=document.querySelector('[data-connected-editor]');if(!form)return;
const access=JSON.parse(form.dataset.editingPermissions||'{"text":true,"images":true,"links":true,"design":true,"settings":true,"publish":true}'),allowed=new Set(JSON.parse(form.dataset.allowedFields||'null')||[]);
const find=s=>form.querySelector(s),frame=find('[data-connected-preview]'),origin=form.dataset.origin;
const schema=JSON.parse(find('[data-field-schema]').textContent),storage=find('[data-field-values]'),settingsStorage=find('[data-image-settings]');
const sectionStorage=find('[data-section-values]');
let hiddenSections=JSON.parse(sectionStorage?.value||'[]');
let values=JSON.parse(storage.value),imageSettings=JSON.parse(settingsStorage.value),selected=null,undo=[],redo=[],clean=true,savedRange=null,revision=0;
const status=find('[data-editor-status]'),rich=find('[data-richtext]'),plain=find('[data-plain-value]'),tools=window.CareFileEditor;
const defaults=()=>({width:'auto',ratio:'auto',filter:'none',align:'theme',focusX:50,focusY:50});
const cloneState=()=>({values:{...values},imageSettings:structuredClone(imageSettings),hiddenSections:[...hiddenSections]});
function broadcast(){refreshSliderValues();storage.value=JSON.stringify(values);settingsStorage.value=JSON.stringify(imageSettings);if(sectionStorage)sectionStorage.value=JSON.stringify(hiddenSections);refreshSectionControls();frame.contentWindow.postMessage({type:'care:fields',fields:values,imageSettings,hiddenSections,editableFields:[...allowed]},origin);}
function refreshSectionControls(){
 const panel=find('[data-sections-panel]');if(!panel)return;
 panel.querySelectorAll('[data-remove-section]').forEach(button=>{const removed=hiddenSections.includes(button.dataset.removeSection);button.textContent=removed?panel.dataset.restoreLabel:panel.dataset.removeLabel;button.closest('.connected-section-row').classList.toggle('is-removed',removed);});
}
form.querySelectorAll('[data-remove-section]').forEach(button=>button.addEventListener('click',()=>{
 undo.push(cloneState());redo=[];const id=button.dataset.removeSection;
 hiddenSections=hiddenSections.includes(id)?hiddenSections.filter(item=>item!==id):[...hiddenSections,id];
 markChange();
}));
refreshSectionControls();
function markChange(){revision++;clean=false;status.textContent='Unsaved changes';refreshRepeaterControls();broadcast();}
function refreshRepeaterControls(){
 form.querySelectorAll('[data-repeat-controls]').forEach(control=>{
  const id=control.dataset.countField,count=Number(values[id]);
  control.querySelectorAll('option').forEach(option=>option.hidden=Number(option.dataset.index)>=count);
  control.querySelector('[data-repeat-add]').disabled=count>=schema[id].max;
  control.querySelector('[data-repeat-remove]').disabled=count<=schema[id].min;
 });
 const picker=find('[data-field-picker]');
 for(const option of picker.options){const rule=schema[option.value]?.repeat;if(rule)option.hidden=rule.index>=Number(values[rule.countField]);}
}
form.querySelectorAll('[data-repeat-controls]').forEach(control=>{
 const id=control.dataset.countField,picker=control.querySelector('[data-repeat-picker]');
 const selectReview=index=>{const option=picker.options[index];picker.value=option.value;find('[data-field-picker]').value=option.value;find('[data-field-picker]').dispatchEvent(new Event('change'));};
 picker.addEventListener('change',()=>{find('[data-field-picker]').value=picker.value;find('[data-field-picker]').dispatchEvent(new Event('change'));});
 control.querySelector('[data-repeat-add]').addEventListener('click',()=>{const count=Number(values[id]);if(count>=schema[id].max)return;update(id,String(count+1));selectReview(count);});
 control.querySelector('[data-repeat-remove]').addEventListener('click',()=>{const count=Number(values[id]);if(count<=schema[id].min)return;update(id,String(count-1));selectReview(count-2);});
});
refreshRepeaterControls();
for(const option of find('[data-field-picker]').options)if(option.value&&!allowed.has(option.value)){option.disabled=true;option.hidden=true;}
if(!access.design){for(const node of form.querySelectorAll('[data-repeat-add],[data-repeat-remove],[data-image-setting],[data-focus-image]')){const label=node.closest('label');(label||node).hidden=true;}for(const node of form.querySelectorAll('[data-repeat-add],[data-repeat-remove],[data-remove-section]'))node.disabled=true;}
function update(id,value){if(!schema[id]||!allowed.has(id)||values[id]===value)return;undo.push(cloneState());redo=[];values[id]=value;if(schema[id].sharedKey)for(const[key,field]of Object.entries(schema))if(field.sharedKey===schema[id].sharedKey)values[key]=value;markChange();}

const sliders=JSON.parse(find('[data-slider-schema]')?.textContent||'[]');
const sliderPanel=find('[data-sliders-panel]'),sliderContent=find('[data-sliders-content]');
const english=document.documentElement.lang!=='de',label=(en,de)=>globalThis.CareAdminI18n?.text(en,de)??(english?en:de);
function plainText(html){const box=document.createElement('div');box.innerHTML=html||'';return box.textContent;}
function refreshSliderValues(){
 if(!sliderContent)return;
 sliderContent.querySelectorAll('[data-slide-field]').forEach(input=>{if(document.activeElement!==input)input.value=schema[input.dataset.slideField].type==='richtext'?plainText(values[input.dataset.slideField]):values[input.dataset.slideField]||'';});
 sliderContent.querySelectorAll('[data-slide-image]').forEach(img=>{img.src=imageUrl(values[img.dataset.slideImage]);});
}
function openSliders(index=0){
 if(!sliderPanel||!sliders[index])return;selected=null;savedRange=null;find('[data-inspector]').hidden=true;find('[data-sections-panel]').hidden=true;sliderPanel.hidden=false;sliderContent.replaceChildren();
 sliders[index].forEach((slide,i)=>{
  const ids=slide.fields,labels=slide.labels||{},translations={'Alternative text':'Alternativtext','Slide number':'Slide-Nummer','Category':'Kategorie','Title':'Titel','Button text':'Button-Text','Link':'Link'};
  const group=document.createElement('details');group.className='connected-slide';group.open=i===0;
  const heading=document.createElement('summary');heading.textContent=label('Slide ','Slide ')+(i+1);group.append(heading);
  for(const id of ids){const field=schema[id];if(!field)continue;
   if(field.type==='image'){
    const button=document.createElement('button');button.type='button';button.className='current-image-button';
    const img=document.createElement('img');img.dataset.slideImage=id;img.alt=field.label;
    const caption=document.createElement('span');caption.textContent=label('Change image','Bild ändern');button.append(img,caption);
    button.addEventListener('click',()=>tools.openMedia({host:form,token:find('[name="_token"]').value,current:values[id],apply:image=>{update(id,image.src);if(field.altField)update(field.altField,image.metadata?.alt_text||'');}}));group.append(button);
   }else{
    const wrapper=document.createElement('label');wrapper.textContent=labels[id]?label(labels[id],translations[labels[id]]||labels[id]):field.label;
    const input=document.createElement('input');input.type='text';input.dataset.slideField=id;
    input.addEventListener('input',()=>{let value=input.value;if(field.type==='richtext'){const box=document.createElement('div');box.textContent=value;value=box.innerHTML;}update(id,value);});wrapper.append(input);group.append(wrapper);
   }
  }sliderContent.append(group);
 });refreshSliderValues();sliderPanel.scrollIntoView({block:'nearest'});
}
find('[data-open-sliders]')?.addEventListener('click',()=>openSliders());

function currentSettings(){return imageSettings[selected?.id]||defaults();}
function imageUrl(src){return src?.startsWith('/theme/')||src?.startsWith('/assets/')?origin+src:src?.startsWith('/uploads/')?location.origin+src:src;}
function renderImagePanel(){
 const image=schema[selected?.id]?.type==='image';
 find('[data-image-panel]').hidden=!image;
 if(!image)return;
 const src=values[selected.id]||'';
 find('[data-current-image]').src=imageUrl(src);
 find('[data-current-image]').alt=values[selected.alt]||schema[selected.id].label;
 find('[data-focus-preview]').src=imageUrl(src);
 find('[data-focus-preview]').alt=schema[selected.id].label;
 for(const control of form.querySelectorAll('[data-image-setting]'))control.value=String(currentSettings()[control.dataset.imageSetting]??defaults()[control.dataset.imageSetting]);
 const settings=currentSettings();
 find('[data-focus-marker]').style.left=`${settings.focusX}%`;
 find('[data-focus-marker]').style.top=`${settings.focusY}%`;
}
function select(info){if(!schema[info.id]||!allowed.has(info.id))return;if(sliderPanel)sliderPanel.hidden=true;savedRange=null;selected={...info,alt:info.alt||schema[info.id].altField||''};find('[data-inspector]').removeAttribute('hidden');if(!info.inline)find('[data-connected-preview]').focus();
 find('[data-selected-label]').textContent=schema[info.id].label;
 find('[data-field-picker]').value=info.id;
 const type=schema[info.id].type;plain.maxLength=schema[info.id].maxLength||window.CareTextDefinitions.limit('page');
 find('[data-text-tools]').hidden=type!=='richtext'||!access.design;find('[data-link-tools]').hidden=true;rich.hidden=type!=='richtext'||!access.design;rich.contentEditable=String(access.design);rich.innerHTML=type==='richtext'?values[info.id]:'';refreshWeightPicker(info);
 find('[data-value-label]').hidden=type==='richtext'||type==='image';plain.value=values[info.id]||'';
 find('[data-link-label]').hidden=!info.link||!allowed.has(info.link);find('[data-link-value]').value=info.link?values[info.link]:'';
 find('[data-alt-label]').hidden=!selected.alt;find('[data-alt-value]').value=selected.alt?values[selected.alt]:'';
 find('[data-media]').hidden=type!=='image'||!access.images;if(!info.inline)find('[data-connected-preview]').blur();
 find('[data-richtext]').parentElement.hidden=false;
 renderImagePanel();
}
window.addEventListener('message',e=>{if(e.origin!==origin||e.source!==frame.contentWindow)return;if(e.data?.type==='care:deselect'){selected=null;savedRange=null;if(sliderPanel)sliderPanel.hidden=true;find('[data-inspector]').hidden=true;}if(e.data?.type==='care:slider')openSliders(e.data.index);if(e.data?.type==='care:select')select(e.data);if(e.data?.type==='care:inline'&&allowed.has(e.data.id)){update(e.data.id,e.data.value);if(selected?.id===e.data.id){plain.value=values[e.data.id];if(document.activeElement!==rich)rich.innerHTML=values[e.data.id];}}if(e.data?.type==='care:ready')broadcast();});
find('[data-field-picker]').addEventListener('change',e=>{if(e.target.value)select({id:e.target.value});});
function rememberSelection(){
 const selection=window.getSelection();
 if(selection?.rangeCount&&rich.contains(selection.anchorNode)&&rich.contains(selection.focusNode))savedRange=selection.getRangeAt(0).cloneRange();
}
function restoreSelection(){
 if(!savedRange||!rich.contains(savedRange.startContainer)||!rich.contains(savedRange.endContainer))return false;
 rich.focus();const selection=window.getSelection();selection.removeAllRanges();selection.addRange(savedRange);return true;
}
const weightPicker=find('[data-font-weight]');
function refreshWeightPicker(info={}){
 if(!weightPicker)return;
 const styled=rich.querySelector('[style*="font-weight"]');
 const weight=styled?.style.fontWeight||info.fontWeight||'';
 weightPicker.value=/^[1-9]00$/.test(weight)?weight:'';
}
weightPicker?.addEventListener('change',()=>{
 if(!selected||schema[selected.id]?.type!=='richtext'||!/^[1-9]00$/.test(weightPicker.value))return;
 const weight=weightPicker.value;
 let range;
 if(savedRange&&!savedRange.collapsed&&rich.contains(savedRange.startContainer)&&rich.contains(savedRange.endContainer))range=savedRange.cloneRange();
 else{range=document.createRange();range.selectNodeContents(rich);}
 const walker=document.createTreeWalker(rich,NodeFilter.SHOW_TEXT),segments=[];
 while(walker.nextNode()){
  const node=walker.currentNode;if(!node.length||!range.intersectsNode(node))continue;
  const start=node===range.startContainer?range.startOffset:0,end=node===range.endContainer?range.endOffset:node.length;
  if(end>start)segments.push({node,start,end});
 }
 const spans=[];
 for(const {node,start,end}of segments){
  if(end<node.length)node.splitText(end);
  const text=start?node.splitText(start):node;
  const span=document.createElement('span');span.style.setProperty('font-weight',weight,'important');text.replaceWith(span);span.append(text);spans.push(span);
 }
 if(!spans.length)return;
 const next=document.createRange();next.setStartBefore(spans[0]);next.setEndAfter(spans.at(-1));savedRange=next;
 update(selected.id,rich.innerHTML);
});
rich.addEventListener('mouseup',rememberSelection);rich.addEventListener('keyup',rememberSelection);
rich.addEventListener('input',()=>{rememberSelection();if(selected)update(selected.id,rich.innerHTML);});
plain.addEventListener('input',()=>{if(selected)update(selected.id,plain.value);});
find('[data-link-value]').addEventListener('input',e=>{if(selected?.link)update(selected.link,e.target.value);});
find('[data-alt-value]').addEventListener('input',e=>{if(selected?.alt)update(selected.alt,e.target.value);});
form.querySelectorAll('[data-image-setting]').forEach(control=>control.addEventListener('change',()=>{
 if(!access.design||!selected||schema[selected.id]?.type!=='image')return;
 undo.push(cloneState());redo=[];imageSettings={...imageSettings,[selected.id]:{...currentSettings(),[control.dataset.imageSetting]:control.value}};markChange();renderImagePanel();
}));
find('[data-focus-image]').addEventListener('click',event=>{
 if(!access.design||!selected||schema[selected.id]?.type!=='image')return;
 const rect=event.currentTarget.getBoundingClientRect(),focusX=Math.round(Math.max(0,Math.min(100,(event.clientX-rect.left)/rect.width*100))),focusY=Math.round(Math.max(0,Math.min(100,(event.clientY-rect.top)/rect.height*100)));
 undo.push(cloneState());redo=[];imageSettings={...imageSettings,[selected.id]:{...currentSettings(),focusX,focusY}};markChange();renderImagePanel();
});
find('[data-current-image-button]').addEventListener('click',()=>find('[data-media]').click());
form.querySelectorAll('[data-command]').forEach(button=>{
 button.addEventListener('mousedown',event=>event.preventDefault());
 button.addEventListener('click',()=>{
  if(savedRange)restoreSelection();else rich.focus();
  if(button.dataset.command==='hiliteColor')document.execCommand('styleWithCSS',false,true);
  document.execCommand(button.dataset.command,false,button.dataset.commandValue||null);
  rich.dispatchEvent(new Event('input',{bubbles:true}));
 });
});
find('[data-toggle-link-tools]').addEventListener('mousedown',event=>event.preventDefault());
find('[data-toggle-link-tools]').addEventListener('click',()=>{
 const panel=find('[data-link-tools]');panel.hidden=!panel.hidden;if(panel.hidden)return;
 const node=savedRange?.startContainer,anchor=(node?.nodeType===1?node:node?.parentElement)?.closest('a');
 find('[data-link-url]').value=anchor?.getAttribute('href')||'';find('[data-link-url]').setCustomValidity('');
 find('[data-link-target]').value=anchor?.target==='_blank'?'_blank':'';find('[data-link-url]').focus();
});
find('[data-apply-link]').addEventListener('mousedown',event=>event.preventDefault());
find('[data-apply-link]').addEventListener('click',()=>{
 const input=find('[data-link-url]'),url=input.value.trim();
 if(!tools.validLink(url)){input.setCustomValidity('Enter a secure web URL or a local link.');input.reportValidity();return;}
 input.setCustomValidity('');
 if(!tools.applyLink(rich,savedRange,url,find('[data-link-target]').value==='_blank')){status.textContent='Select text before applying a link.';return;}
 rich.dispatchEvent(new Event('input',{bubbles:true}));rememberSelection();
});
find('[data-remove-link]').addEventListener('mousedown',event=>event.preventDefault());
find('[data-remove-link]').addEventListener('click',()=>{
 if(savedRange)restoreSelection();else rich.focus();document.execCommand('unlink');rich.dispatchEvent(new Event('input',{bubbles:true}));rememberSelection();
});
form.querySelectorAll('[data-width]').forEach(b=>b.addEventListener('click',()=>{frame.style.width=b.dataset.width+'px';frame.style.maxWidth=b.dataset.width==='1440'?'100%':'none';}));
find('[data-panel]').addEventListener('click',()=>{find('[data-settings]').hidden=!find('[data-settings]').hidden;});
find('[data-panel="sections"]')?.addEventListener('click',()=>{const panel=find('[data-sections-panel]');panel.hidden=!panel.hidden;});
const fullscreenContainer=form.closest('main'),fullscreenToggle=find('[data-fullscreen]'),returnWorkspace=find('[data-return-workspace]'),en=document.documentElement.lang.startsWith('en');
let fullscreenOverflow='';
function syncFullscreen(){const active=document.fullscreenElement===fullscreenContainer||fullscreenContainer.classList.contains('connected-fallback-fullscreen');returnWorkspace.hidden=!active;fullscreenToggle.textContent=active?(globalThis.CareAdminI18n?.text('Exit full screen','Vollbild verlassen')??(en?'Exit full screen':'Vollbild verlassen')):(globalThis.CareAdminI18n?.text('Full screen','Vollbild')??(en?'Fullscreen':'Vollbild'));fullscreenToggle.setAttribute('aria-pressed',String(active));}
async function leaveFullscreen(){if(document.fullscreenElement===fullscreenContainer)await document.exitFullscreen();if(fullscreenContainer.classList.contains('connected-fallback-fullscreen')){fullscreenContainer.classList.remove('connected-fallback-fullscreen');document.body.style.overflow=fullscreenOverflow;}syncFullscreen();}
fullscreenToggle.addEventListener('click',async()=>{if(document.fullscreenElement===fullscreenContainer||fullscreenContainer.classList.contains('connected-fallback-fullscreen')){await leaveFullscreen();return;}try{await fullscreenContainer.requestFullscreen();}catch{fullscreenOverflow=document.body.style.overflow;document.body.style.overflow='hidden';fullscreenContainer.classList.add('connected-fallback-fullscreen');}syncFullscreen();});
returnWorkspace.addEventListener('click',leaveFullscreen);document.addEventListener('fullscreenchange',syncFullscreen);window.addEventListener('keydown',event=>{if(event.key==='Escape'&&fullscreenContainer.classList.contains('connected-fallback-fullscreen'))leaveFullscreen();});syncFullscreen();
function history(from,to){if(!from.length)return;to.push(cloneState());const state=from.pop();values=state.values;imageSettings=state.imageSettings;hiddenSections=state.hiddenSections||[];markChange();if(selected)select(selected);}
find('[data-undo]').addEventListener('click',()=>history(undo,redo));find('[data-redo]').addEventListener('click',()=>history(redo,undo));
find('[data-media]').addEventListener('click',()=>{
 const {id,alt}=selected, current=values[id];
 tools.openMedia({host:form,token:find('[name="_token"]').value,current,
  apply(image){
   const altValue=image.metadata?.alt_text??(image.src===values[id]?values[alt]:'');
   if(values[id]!==image.src||(alt&&values[alt]!==altValue)){
    undo.push(cloneState());redo=[];values[id]=image.src;
    if(alt)values[alt]=altValue;
    markChange();
   }
   plain.value=values[id];find('[data-alt-value]').value=values[alt]||'';renderImagePanel();
  },
  onAlt(image){
   if(alt&&values[id]===image.src){update(alt,image.metadata.alt_text);find('[data-alt-value]').value=values[alt];renderImagePanel();}
  },
 });
});
find('[data-settings]').addEventListener('input',markChange);
tools.save(form,{
 before(){broadcast();return revision;},
 onSaved(result,sentRevision){const shared=find('[name="Entry[sharedVersion]"]');if(shared&&result.sharedVersion)shared.value=result.sharedVersion;if(revision===sentRevision){clean=true;status.textContent=result.status==='published'?form.dataset.savedMessage:form.dataset.draftMessage;if(form.dataset.contentMap==='true')location.reload();}},
 message:result=>result==='published'?form.dataset.savedMessage:form.dataset.draftMessage,
});
window.addEventListener('beforeunload',e=>{if(!clean){e.preventDefault();e.returnValue='';}});
})();
