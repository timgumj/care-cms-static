<script>
 import {beginDrag} from './drag-feedback.js';
 import {onMount} from 'svelte';
 import {boxCss,boxClasses} from './box-model.js';
 import './box.css';
 import TextElements from './TextElements.svelte';
 import {elementsOf} from './text-elements.js';
 let {doc,page='home',editing=false,canDesign=true,selected='',selectedSlide=0,selectedText='',textArea='body',device='auto',onselect=()=>{},ontextchange=()=>{}}=$props();
 let slideIndexes=$state({});
 let website;
 const sectionList=$derived(doc.pages.find(item=>item.id===page)?.sections||[]);
 const spacing=$derived({compact:30,comfortable:54,spacious:78}[doc.design.spacing]);
 function choose(event,id,field='section'){if(editing){event.preventDefault();event.stopPropagation();onselect(id,field);}}
 function drag(event,payload){beginDrag(event,payload);}
 function drop(event,id){if(!editing||!canDesign)return;event.preventDefault();event.stopPropagation();try{onselect(id,'drop:'+encodeURIComponent(JSON.stringify(JSON.parse(event.dataTransfer.getData('application/x-care-module')))));}catch{}}
 function currentIndex(section){if(section.type!=='slider')return 0;return editing&&section.id===selected?Math.min(selectedSlide,section.slides.length-1):(slideIndexes[section.id]||0);}
 function move(section,step){slideIndexes={...slideIndexes,[section.id]:(currentIndex(section)+step+section.slides.length)%section.slides.length};}
 onMount(()=>{
  if(editing||!globalThis.IntersectionObserver||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
  const observer=new IntersectionObserver(entries=>{for(const entry of entries)if(entry.isIntersecting){entry.target.classList.add('is-visible');observer.unobserve(entry.target);}},{threshold:.1});
  website.querySelectorAll('[data-motion]:not([data-motion="none"])').forEach(el=>{el.classList.add('motion-ready');observer.observe(el);});
  return()=>observer.disconnect();
 });
</script>

<div bind:this={website} class:editing class="care-website" style={`--site-primary:${doc.design.primary};--site-bg:${doc.design.background};--site-text:${doc.design.text};--site-font:'${doc.design.font}';--site-space:${spacing}px;--site-body:${doc.design.bodySize}px`}>
 <header class="site-header">
  <a class="site-brand" href="/pilot-site/" onclick={e=>choose(e,'header','name')}>{doc.site.name}<small>{doc.site.tagline}</small></a>
  <nav aria-label="Website"><a href="/pilot-site/" aria-current={page==='home'?'page':undefined} onclick={e=>{if(editing){e.preventDefault();onselect('page:home');}}}>Home</a><a href="/pilot-site/about/" aria-current={page==='about'?'page':undefined} onclick={e=>{if(editing){e.preventDefault();onselect('page:about');}}}>About</a></nav>
  {#if editing&&canDesign}<button class="global-link" onclick={e=>choose(e,'header','name')}>↗ Global header</button>{/if}
 </header>
 <main>
  {#each sectionList as section (section.id)}
   {@const slide=section.type==='slider'?section.slides[currentIndex(section)]:section}
   <section class:selected={editing&&selected===section.id} class={'site-section '+boxClasses(section.box,device)} ondragover={e=>{if(editing&&canDesign)e.preventDefault();}} ondrop={e=>drop(e,section.id)} class:hero={section.type==='hero'} class:slider={section.type==='slider'} aria-label={section.type+' section'} data-section-id={section.id} data-motion={section.animation} style={`--local-space:${{small:.6,normal:1,large:1.35}[section.layout.spacing]};--columns:${{equal:'1fr 1fr','wide-text':'1.4fr 1fr','wide-image':'1fr 1.4fr','text-only':'1fr'}[section.layout.columns]};--align:${section.layout.align};${boxCss(section.box,{paddingTop:'calc(var(--site-space)*var(--local-space))',paddingBottom:'calc(var(--site-space)*var(--local-space))',paddingLeft:'5%',paddingRight:'5%'})}`}>
    {#if editing}<button draggable={canDesign} ondragstart={e=>drag(e,{kind:'section',id:section.id})} class="section-handle" onclick={e=>choose(e,section.id)} aria-label={`Edit ${section.type} section`}>✎ {section.type==='hero'?'Hero':section.type==='slider'?'Slider':'Image & text'}</button>{/if}
    {#if section.type==='slider'}<div class="slider-heading"><TextElements elements={elementsOf(section)} {editing} {canDesign} {device} imageRatio={section.type==='slider'?'4/3':'4/4.2'} onedit={ontextchange} dragContext={{section:section.id,slide:currentIndex(section),area:'intro',column:'content'}} selected={selected===section.id&&textArea==='intro'?selectedText:''} onselect={(id,action)=>onselect(section.id,'intro:'+id+(action?':'+action:''))}/></div>{/if}
    <div class={'section-grid '+boxClasses(section.gridBox,device)} style={boxCss(section.gridBox,{gap:'clamp(20px,4cqw,52px)',hidden:'grid'})} class:image-left={section.layout.imageSide==='left'}>
     <div class={'section-copy '+boxClasses(slide.contentBox,device)} style={boxCss(slide.contentBox)}>
      <TextElements elements={elementsOf(slide,section.type==='hero'?'h1':'h2')} {editing} {canDesign} {device} imageRatio={section.type==='slider'?'4/3':'4/4.2'} onedit={ontextchange} dragContext={{section:section.id,slide:currentIndex(section),area:'body',column:'content'}} selected={selected===section.id&&textArea==='body'?selectedText:''} onselect={(id,action)=>onselect(section.id,'element:'+id+(action?':'+action:''))}/>
      {#if section.type==='slider'}<div class="slider-navigation"><button aria-label="Previous slide" disabled={editing} onclick={()=>move(section,-1)}>←</button><span data-slide-count>{currentIndex(section)+1} / {section.slides.length}</span><button aria-label="Next slide" disabled={editing} onclick={()=>move(section,1)}>→</button>{#if editing}<small>Paused while editing</small>{/if}</div>{/if}
     </div>
     <div class="section-media" class:text-only={section.layout.columns==='text-only'}>
      <TextElements elements={elementsOf(slide,section.type==='hero'?'h1':'h2')} {editing} {canDesign} {device} imageRatio={section.type==='slider'?'4/3':'4/4.2'} onedit={ontextchange} dragContext={{section:section.id,slide:currentIndex(section),area:'body',column:'media'}} selected={selected===section.id&&textArea==='body'?selectedText:''} onselect={(id,action)=>onselect(section.id,'element:'+id+(action?':'+action:''))}/>
     </div>
    </div>
   </section>
  {/each}
 </main>
 <footer class="site-footer"><div><strong>{doc.site.name}</strong><p>{#if editing&&canDesign}<button class="edit-copy" onclick={e=>choose(e,'footer','footer')}>{doc.site.footer}</button>{:else}{doc.site.footer}{/if}</p></div>{#if editing&&canDesign}<button class="global-link" onclick={e=>choose(e,'footer','footer')}>↗ Global footer</button>{:else if !editing}<a href="/pilot-site/">Back to home ↑</a>{/if}</footer>
</div>

<style>
 @font-face{font-family:'Hanken Grotesk';src:url('/assets/fonts/hanken-grotesk-variable.ttf') format('truetype');font-weight:100 900;font-display:swap}
 .care-website{background:var(--site-bg);color:var(--site-text);font-family:var(--site-font),Arial,sans-serif;font-size:var(--site-body);line-height:1.5;width:100%;isolation:isolate}
 .care-website *{box-sizing:border-box} .care-website button,.care-website a{font-family:inherit} .site-header{padding:24px 5%;display:flex;align-items:center;gap:24px;flex-wrap:wrap;border-bottom:1px solid color-mix(in srgb,var(--site-text) 18%,transparent)}
 .site-brand{font-size:29px;font-weight:700;letter-spacing:-1px;text-decoration:none;color:var(--site-primary)}.site-brand small{display:block;font-size:12px;letter-spacing:0;font-weight:400}.site-header nav{display:flex;gap:20px;margin-left:auto}.site-header nav a{font-size:14px;color:inherit;text-decoration:none}.site-header nav a[aria-current]{text-decoration:underline;text-underline-offset:5px}
 .site-section{position:relative;padding:calc(var(--site-space)*var(--local-space)) 5%}.site-section+.site-section{border-top:1px solid color-mix(in srgb,var(--site-text) 15%,transparent)}.site-section.hero{background:color-mix(in srgb,var(--site-primary) 6%,var(--site-bg))}
 .section-grid{display:grid;grid-template-columns:var(--columns);gap:clamp(20px,4cqw,52px);align-items:var(--align)}.section-grid.image-left .section-media{order:-1}.section-copy,.section-media{min-width:0}.section-media.text-only{display:none}
 .slider-heading{max-width:600px;margin-bottom:28px}.slider-navigation{display:flex;align-items:center;gap:14px;margin-top:24px;font-size:14px}.slider-navigation button{border:1px solid currentColor;background:none;color:inherit;width:38px;height:38px}.slider-navigation small{font-size:12px;opacity:.7}.slider-navigation button:disabled{opacity:.35}
 .site-footer{display:flex;justify-content:space-between;align-items:center;gap:20px;background:var(--site-primary);color:var(--site-bg);padding:36px 5%}.site-footer strong{font-size:25px}.site-footer p{margin:10px 0 0}.site-footer a{color:inherit;font-size:14px}.global-link{border:1px solid #111;color:#111;background:#E2F755;padding:6px 9px;font-size:12px!important;white-space:nowrap}
 .editing .site-section.selected{outline:2px solid #111;outline-offset:-2px}.section-handle{position:absolute;top:0;left:0;z-index:2;background:#E2F755;border:1px solid #111;padding:5px 10px;color:#111;font-size:12px!important}.edit-copy{display:block;width:100%;padding:0!important;border:0!important;background:transparent!important;color:inherit!important;text-align:inherit!important;font:inherit!important;letter-spacing:inherit!important;line-height:inherit!important;cursor:text}.editing .image-hit{cursor:pointer}.care-website{container-type:inline-size}
 :global(.motion-ready){transition:opacity .55s ease,transform .55s ease;opacity:0}:global(.motion-ready[data-motion=rise]){transform:translateY(22px)}:global(.motion-ready.is-visible){opacity:1;transform:none}
 @container(max-width:540px){.section-grid{grid-template-columns:1fr!important}.section-grid.image-left .section-media{order:initial}.site-header{padding:20px 6%;gap:16px}.site-header .global-link{display:none}.site-footer{align-items:flex-start;flex-direction:column}}
 @media(prefers-reduced-motion:reduce){:global(.motion-ready){opacity:1;transform:none;transition:none}}
</style>
