import {createTextStyle,textDefault} from './text-definitions.js';
import {newBox} from './box-model.js';
export const textStyle=createTextStyle;
export function elementsOf(item,tag='h2'){
 return item.elements??[{id:'heading',tag,text:item.title||'',style:textStyle()},{id:'description',tag:'p',text:item.text||'',style:textStyle()}];
}
export function newElement(tag='h2',text){return {id:'text-'+crypto.randomUUID().slice(0,8),tag,column:'content',box:newBox(),text:text??textDefault(tag),style:textStyle()};}
export function syncSummary(item){if(!item?.elements)return;item.title=item.elements.find(e=>(e.kind||'text')==='text'&&e.tag!=='p')?.text.slice(0,200)||'';item.text=item.elements.find(e=>e.tag==='p')?.text||'';const image=item.elements.find(e=>e.kind==='image'),button=item.elements.find(e=>e.kind==='button');if(image){item.image=image.src;item.alt=image.alt;}if(button){item.button=button.text.slice(0,100);item.href=button.href;}}
export function elementCss(element){
 const s=element.style||{},rules=[];
 if(s.family&&s.family!=='global')rules.push(`--text-family:'${s.family}'`);
 if(s.weight)rules.push('--text-weight:'+s.weight);
 for(const device of ['desktop','tablet','mobile'])if(s.sizes?.[device]!=null)rules.push(`--text-${device}:${s.sizes[device]}px`);
 if(s.lineHeight!=null)rules.push('--text-line-height:'+s.lineHeight);
 if(s.align&&s.align!=='inherit')rules.push('--text-align:'+s.align);
 if(s.color)rules.push('--text-color:'+s.color);
 if(s.spaceAfter!=null)rules.push('--text-space:'+s.spaceAfter+'px');
 for(const [key,property] of Object.entries({letterSpacing:'letter-spacing',transform:'text-transform',fontStyle:'font-style',decoration:'text-decoration',direction:'direction',hyphens:'hyphens',wrap:'text-wrap',opticalSizing:'font-optical-sizing',columns:'column-count',variableWeight:'font-weight',strokeWidth:'-webkit-text-stroke-width',strokeColor:'-webkit-text-stroke-color'}))if(s[key]!=null&&s[key]!=='')rules.push(property+':'+s[key]+(['letterSpacing','strokeWidth'].includes(key)?'px':''));
 if(s.shadow)rules.push('text-shadow:'+({none:'none',soft:'0 2px 6px #0003',strong:'1px 3px 4px #0008',outline:'-1px 0 #0005,1px 0 #0005,0 -1px #0005,0 1px #0005'})[s.shadow]);
 return rules.join(';');
}
