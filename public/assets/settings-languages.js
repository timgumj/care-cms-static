document.querySelectorAll('[data-care-website-languages]').forEach(select=>{
 const update=()=>document.querySelectorAll('[data-care-home-language]').forEach(label=>{
  const active=select.value.split(',').includes(label.dataset.careHomeLanguage);
  label.hidden=!active;label.querySelector('select').disabled=!active;
 });
 select.addEventListener('change',update);update();
});
