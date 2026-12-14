(() => {
 'use strict';
 document.body.classList.remove('ea-dark-scheme');
 document.body.classList.add('ea-light-scheme');
 document.body.setAttribute('data-bs-theme','light');
 // Backend destinations stay in this workspace; frontend previews keep their own tab.
 for(const link of document.querySelectorAll('a[href]')){
  const url=new URL(link.href,location.href);
  if(url.origin===location.origin&&url.pathname.startsWith('/manage/')&&!/^\/manage\/(?:content-view|media\/download)\//.test(url.pathname))link.target='_self';
 }
 const collapse=document.querySelector('[data-sidebar-collapse]');
 const userFilter=document.querySelector('[data-cms-user-filter]');
 if(userFilter){
  const search=userFilter.querySelector('[data-account-search]');
  const role=userFilter.querySelector('[data-account-role]');
  const count=userFilter.querySelector('[data-account-count]');
  const rows=[...document.querySelectorAll('[data-account-row]')];
  const update=()=>{
   const query=search.value.trim().toLocaleLowerCase();
   let matches=0;
   for(const row of rows){
    row.hidden=!(row.cells[0].textContent.toLocaleLowerCase().includes(query)&&(!role.value||row.dataset.accountRow===role.value));
    if(!row.hidden)matches++;
   }
   count.textContent=matches+' / '+rows.length;
  };
  userFilter.hidden=false;
  search.addEventListener('input',update);
  role.addEventListener('change',update);
  update();
 }
 const editorPage=Boolean(document.querySelector('body.ea-edit [data-pm-editor], body.ea-new [data-pm-editor]'));
 let collapsed=editorPage;try{if(!editorPage)collapsed=localStorage.getItem('care-sidebar-collapsed')==='1';}catch{}
 const parents=[...document.querySelectorAll('[data-sidebar-parent]')];
 const desktop=matchMedia('(min-width:992px)');
 const iconRail=()=>desktop.matches&&collapsed;
 const submenuToggle=item=>item.querySelector('[data-submenu-toggle]');
 function syncSubmenu(item){
  const inline=!iconRail()&&item.classList.contains('is-inline-open');
  submenuToggle(item).setAttribute('aria-expanded',String(inline||item.classList.contains('is-open')));
 }
 function shut(item){
  item.classList.remove('is-open');
  syncSubmenu(item);
 }
 function open(item){
  if(!desktop.matches||(!iconRail()&&item.classList.contains('is-inline-open')))return;
  parents.filter(other=>other!==item).forEach(shut);
  const menu=item.querySelector('.cms-sidebar-submenu');
  const top=item.getBoundingClientRect().top;
  menu.style.setProperty('--submenu-top',Math.max(64,Math.min(top,innerHeight-300))+'px');
  item.classList.add('is-open');
  syncSubmenu(item);
 }
 const applyCollapse=()=>{
  document.body.classList.toggle('cms-sidebar-collapsed',collapsed);
  if(collapse){
   const label=collapsed?collapse.dataset.expandLabel:collapse.dataset.collapseLabel;
   collapse.setAttribute('aria-expanded',String(!collapsed));
   collapse.setAttribute('aria-label',label);
   collapse.title=label;
  }
  parents.forEach(shut);
 };
 for(const item of parents){
  let timer;
  item.addEventListener('pointerenter',()=>{clearTimeout(timer);open(item);});
  item.addEventListener('pointerleave',()=>{
   timer=setTimeout(()=>{if(!item.contains(document.activeElement))shut(item);},180);
  });
  item.addEventListener('focusin',event=>{
   if(!event.target.closest('[data-submenu-toggle]'))open(item);
  });
  item.addEventListener('focusout',()=>{
   setTimeout(()=>{if(!item.contains(document.activeElement))shut(item);},0);
  });
  submenuToggle(item).addEventListener('click',()=>{
   item.classList.toggle('is-inline-open');
   shut(item);
  });
 }
 applyCollapse();
 desktop.addEventListener('change',applyCollapse);
 collapse?.addEventListener('click',()=>{collapsed=!collapsed;applyCollapse();try{if(!editorPage)localStorage.setItem('care-sidebar-collapsed',collapsed?'1':'0');}catch{}});
 const toggle=document.querySelector('[data-cms-sidebar-toggle]');
 toggle?.addEventListener('click',()=>{
  const open=document.body.classList.toggle('cms-sidebar-open');
  toggle.setAttribute('aria-expanded',String(open));
 });
 document.addEventListener('click',event=>{
  parents.forEach(item=>{if(!item.contains(event.target))shut(item);});
  document.querySelectorAll('.cms-toolbar-dropdown[open]').forEach(menu=>{if(!menu.contains(event.target))menu.open=false;});
  if(document.body.classList.contains('cms-sidebar-open')&&!event.target.closest('.cms-custom-sidebar,[data-cms-sidebar-toggle]')){document.body.classList.remove('cms-sidebar-open');toggle?.setAttribute('aria-expanded','false');}
 });
 document.addEventListener('keydown',event=>{
  if(event.key!=='Escape')return;
  parents.forEach(shut);
  document.querySelectorAll('.cms-toolbar-dropdown[open]').forEach(menu=>{menu.open=false;menu.querySelector('summary').focus();});
  if(document.body.classList.contains('cms-sidebar-open')){document.body.classList.remove('cms-sidebar-open');toggle?.setAttribute('aria-expanded','false');toggle?.focus();}
 });
})();
