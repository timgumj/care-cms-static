(() => {
 try {
  document.body.classList.toggle('cms-sidebar-collapsed',document.body.classList.contains('ea-edit')||localStorage.getItem('care-sidebar-collapsed')==='1');
 } catch {}
})();
