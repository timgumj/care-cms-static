<script>
 import {textLimit} from './text-definitions.js';
 let {value='',label='Edit text',onedit=()=>{}}=$props();
 let node,focused=false,composing=false,original='',cancelled=false;
 const plain=text=>Array.from(text.replace(/\r\n?/g,'\n').replace(/\0/g,'')).slice(0,textLimit()).join('');
 function content(el){if(!el.textContent)return '';return plain(el.innerText.replace(/\r\n?/g,'\n'));}
 function render(el,initial){node=el;el.textContent=initial;return {update(next){if(!focused&&el.textContent!==next)el.textContent=next;},destroy(){node=null;}};}
 function start(e){focused=true;cancelled=false;original=value;onedit({phase:'start',text:content(e.currentTarget)});}
 function input(e){if(composing||e.isComposing)return;const el=e.currentTarget,text=content(el);if(Array.from(el.innerText).length>textLimit()){el.textContent=text;const r=document.createRange();r.selectNodeContents(el);r.collapse(false);const s=getSelection();s.removeAllRanges();s.addRange(r);}onedit({phase:'input',text});}
 function finish(e){focused=false;composing=false;if(!cancelled)onedit({phase:'end',text:content(e.currentTarget)});cancelled=false;}
 function key(e){if(e.key==='Escape'){e.preventDefault();e.stopPropagation();cancelled=true;node.textContent=original;onedit({phase:'cancel',text:original});node.blur();}else if(e.key==='Enter'&&(e.ctrlKey||e.metaKey)){e.preventDefault();node.blur();}}
 function paste(e){e.preventDefault();const text=plain(e.clipboardData.getData('text/plain'));if(!document.execCommand('insertText',false,text)){const s=getSelection();if(!s?.rangeCount)return;const r=s.getRangeAt(0);if(!node.contains(r.commonAncestorContainer))return;r.deleteContents();const n=document.createTextNode(text);r.insertNode(n);r.setStartAfter(n);r.collapse(true);s.removeAllRanges();s.addRange(r);input({currentTarget:node});}}
</script>
<span use:render={value} class="text-hit" contenteditable="plaintext-only" role="textbox" aria-label={label} aria-multiline="true" title="Type directly here. Control or Command plus Enter finishes editing. Escape cancels this edit." tabindex="0" spellcheck="true" data-placeholder="Click to write text" onfocus={start} onblur={finish} oninput={input} onkeydown={key} onpaste={paste} oncompositionstart={()=>composing=true} oncompositionend={e=>{composing=false;input(e);}} ondrop={e=>{if(!Array.from(e.dataTransfer?.types||[]).includes('application/x-care-module'))e.preventDefault();}}></span>
<style>
 .text-hit{display:block;width:100%;padding:0;border:0;background:transparent;color:inherit;text-align:inherit;font:inherit;line-height:inherit;letter-spacing:inherit;white-space:pre-wrap;overflow-wrap:anywhere;cursor:text;min-height:1em;outline:none}.text-hit:empty::before{content:attr(data-placeholder);opacity:.5;pointer-events:none}.text-hit:focus-visible{outline:2px solid #111;outline-offset:4px}
</style>
