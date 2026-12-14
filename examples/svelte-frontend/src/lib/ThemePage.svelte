<script>
 import {onMount,tick} from 'svelte';
 import ContentNode from '$lib/ContentNode.svelte';
 let {data}=$props();
 let fields=$state({...data.fields});
 let imageSettings=$state({...data.imageSettings});
 let hiddenSections=$state([...(data.hiddenSections||[])]);
 onMount(()=>{
  window.whDesign=data.template.design;
  window.wombHeartSettings={checkoutUrl:''};
  let disposed=false;
  (async()=>{for(const src of data.template.scripts){
   if(disposed)break;
   await new Promise(resolve=>{const script=document.createElement('script');script.src=src;
    if(src.endsWith('/wordpress.js')||src.includes('/page-'))script.type='module';
    script.onload=resolve;script.onerror=resolve;document.body.append(script);});
  }})();
  function select(event){
   document.querySelector('[data-care-selected]')?.removeAttribute('data-care-selected');
   const slider=event.target.closest('.hero-slider');
   if(slider){event.preventDefault();event.stopImmediatePropagation();parent.postMessage({type:'care:slider',index:[...document.querySelectorAll('.hero-slider')].indexOf(slider)},data.cmsOrigin);return;}

   const element=event.target.closest('[data-care-field]')||
    document.elementsFromPoint(event.clientX,event.clientY).find(item=>item.matches('img[data-care-field]'));
   if(!element){parent.postMessage({type:'care:deselect'},data.cmsOrigin);if(event.target.closest('a'))event.preventDefault();return;}
   event.preventDefault();event.stopImmediatePropagation();
   document.querySelector('[data-care-selected]')?.removeAttribute('data-care-selected');element.setAttribute('data-care-selected','');
   parent.postMessage({type:'care:select',id:element.dataset.careField,link:element.dataset.careLink||element.closest('a[data-care-link]')?.dataset.careLink,alt:element.dataset.careAlt},data.cmsOrigin);
  }
  async function message(event){
   if(!data.preview||event.origin!==data.cmsOrigin||event.source!==parent||event.data?.type!=='care:fields')return;
   const incoming=event.data.fields;if(!incoming||typeof incoming!=='object')return;
   const next={...fields};for(const [id,value]of Object.entries(incoming))if(Object.hasOwn(data.template.fields,id)&&typeof value==='string')next[id]=value;
   fields=next;
   if(Array.isArray(event.data.hiddenSections))hiddenSections=[...event.data.hiddenSections];
   if(event.data.imageSettings&&typeof event.data.imageSettings==='object')imageSettings={...event.data.imageSettings};
   await tick();window.dispatchEvent(new Event('care:repeat-change'));window.dispatchEvent(new Event('care:sections-change'));window.dispatchEvent(new Event('resize'));
  }
  if(data.preview){document.addEventListener('click',select,true);window.addEventListener('message',message);parent.postMessage({type:'care:ready'},data.cmsOrigin);}
  return ()=>{disposed=true;document.removeEventListener('click',select,true);window.removeEventListener('message',message);};
 });
</script>
<svelte:head>
 <title>{data.seo?.title||data.seoTitle||data.title}</title><meta name="description" content={data.seo?.description||data.description}>
 {@html data.seo?.head||''}
 {#each data.template.fontPreloads||[] as href}<link rel="preload" {href} as="font" type="font/woff2" crossorigin="anonymous">{/each}
 {#each data.template.styles as href}<link rel="stylesheet" {href}>{/each}
 {@html `<style>${data.template.spacing}</style>`}
 {@html `<style data-care-typography>${data.template.typographyCss||''}</style>`}
 {@html `<style data-care-element-layout>${data.template.layoutCss||''}</style>`}
 {#if data.preview}<style>[data-care-selected]{outline:2px solid #E2F755!important;outline-offset:4px}[data-care-section][hidden]{display:none!important}</style>{/if}
</svelte:head>
{#if data.studio?.edit}<nav class="care-frontend-toolbar" aria-label="Care Studio"><a href={data.cmsOrigin+'/manage/'}>Care Studio</a><a href={data.cmsOrigin+'/manage/'}>Dashboard</a><a href={data.cmsOrigin+data.studio.edit}>Edit page</a><span>{data.studio.name}</span></nav>{/if}
<a class="skip-link" href="#main">Zum Inhalt</a>
<div data-sveltekit-reload style="display:contents">{#each data.template.nodes as node}<ContentNode {node} {fields} {imageSettings} {hiddenSections} preview={data.preview}/>{/each}</div>
<style>.care-frontend-toolbar{height:32px;position:relative;z-index:100000;display:flex;align-items:center;gap:20px;background:#111;color:white;padding:0 14px;font:13px 'Inter', Arial, sans-serif}.care-frontend-toolbar a{color:white;text-decoration:none}.care-frontend-toolbar span{margin-left:auto}</style>
