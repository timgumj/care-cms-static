<script>
 import {activeDrag,installDragFeedback} from './drag-feedback.js';
 import {onMount} from 'svelte';
 import Page from './Page.svelte';
 let config=$state(null);
 const send=(type,extra={})=>parent.postMessage({type,...extra},location.origin);
 onMount(()=>{
  const receive=event=>{if(event.origin===location.origin&&event.source===parent&&event.data?.type==='care:pilot-state')config=event.data.config;if(event.origin===location.origin&&event.source===parent&&event.data?.type==='care:pilot-drag')activeDrag.set(event.data.payload);};
  addEventListener('message',receive);
  const observer=new ResizeObserver(()=>send('care:pilot-height',{height:Math.ceil(document.body.getBoundingClientRect().height)}));observer.observe(document.body);
  const stopDrag=installDragFeedback(payload=>send('care:pilot-drag',{payload}));
  send('care:pilot-ready');return()=>{stopDrag();observer.disconnect();removeEventListener('message',receive);};
 });
</script>
{#if config}<Page doc={config.doc} page={config.page} editing={config.editing} canDesign={config.canDesign} selected={config.selected} selectedSlide={config.selectedSlide} selectedText={config.selectedText||''} textArea={config.textArea||'body'} device={config.device||'auto'} ontextchange={change=>send('care:pilot-text',{change})} onselect={(id,field)=>send('care:pilot-select',{id,field})}/>{/if}
