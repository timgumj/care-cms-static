(() => {
 document.documentElement.classList.add('care-nav-ready');
 const close=root=>{const items=[...(root.matches?.('[data-menu-open]')?[root]:[]),...root.querySelectorAll('[data-menu-open]')];for(const item of items){item.removeAttribute('data-menu-open');item.querySelector(':scope>.care-nav-label>.care-nav-toggle')?.setAttribute('aria-expanded','false');}};
 const open=item=>{for(const sibling of item.parentElement.children)if(sibling!==item)close(sibling);item.setAttribute('data-menu-open','');item.querySelector(':scope>.care-nav-label>.care-nav-toggle')?.setAttribute('aria-expanded','true');};
 for(const item of document.querySelectorAll('.care-nav-parent')){item.addEventListener('pointerenter',()=>{if(matchMedia('(hover:hover) and (min-width:1101px)').matches)open(item);});item.addEventListener('pointerleave',()=>{if(matchMedia('(hover:hover) and (min-width:1101px)').matches&&!item.contains(document.activeElement))close(item);});}
 document.addEventListener('click',event=>{const toggle=event.target.closest('.care-nav-toggle');if(toggle){const item=toggle.closest('.care-nav-item');if(item.hasAttribute('data-menu-open'))close(item);else open(item);return;}if(!event.target.closest('.care-nav-list'))close(document);});
 document.addEventListener('keydown',event=>{if(event.key!=='Escape')return;const item=event.target.closest('.care-nav-item[data-menu-open]')||[...document.querySelectorAll('.care-nav-item[data-menu-open]')].at(-1);if(item){close(item);item.querySelector(':scope>.care-nav-label>.care-nav-toggle')?.focus();event.preventDefault();}});
 document.addEventListener('focusout',event=>{const root=event.target.closest('.care-nav-list');if(root&&!root.contains(event.relatedTarget))close(root);});
})();
