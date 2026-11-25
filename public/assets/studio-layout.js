(()=>{
 const bar=document.querySelector('body.file-workspace .cms-toolbar');if(!bar)return;
 const sync=()=>{
  const value=Math.ceil(bar.getBoundingClientRect().height)+'px';
  if(document.documentElement.style.getPropertyValue('--care-toolbar-height')!==value)document.documentElement.style.setProperty('--care-toolbar-height',value);
 };
 sync();if(window.ResizeObserver)new ResizeObserver(sync).observe(bar);else addEventListener('resize',sync);
})();
