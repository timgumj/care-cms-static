import {writable,get} from 'svelte/store';
export const activeDrag=writable(null);
export function setDrag(payload){activeDrag.set(payload);if(typeof window!=='undefined')window.dispatchEvent(new CustomEvent('care:drag-change',{detail:payload}));}
export function beginDrag(event,payload){event.stopPropagation();event.dataTransfer.setData('application/x-care-module',JSON.stringify(payload));event.dataTransfer.setData('application/x-care-'+payload.kind,'1');event.dataTransfer.effectAllowed='move';setDrag(payload);}
export function dragKind(event){for(const kind of ['text','button','section','pattern'])if(Array.from(event.dataTransfer?.types||[]).includes('application/x-care-'+kind))return kind;return get(activeDrag)?.kind||'';}
export function installDragFeedback(notify){
 const enter=e=>{const kind=dragKind(e);if(kind&&!get(activeDrag))setDrag({kind});};
 const end=()=>setDrag(null),drop=()=>setTimeout(end,0),change=e=>notify?.(e.detail);
 window.addEventListener('dragenter',enter);window.addEventListener('dragend',end,true);window.addEventListener('drop',drop,true);window.addEventListener('care:drag-change',change);
 return()=>{window.removeEventListener('dragenter',enter);window.removeEventListener('dragend',end,true);window.removeEventListener('drop',drop,true);window.removeEventListener('care:drag-change',change);activeDrag.set(null);};
}
