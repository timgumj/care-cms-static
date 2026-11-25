(()=>{
 const form=document.querySelector('[data-entry-create]');if(!form)return;
 const title=form.elements.title,slug=form.elements.slug;let manual=Boolean(slug.value),last=slug.value;
 const generate=value=>value.toLowerCase().replace(/ä/g,'ae').replace(/ö/g,'oe').replace(/ü/g,'ue').replace(/ß/g,'ss')
  .normalize('NFKD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,100).replace(/-+$/,'');
 slug.addEventListener('input',()=>{manual=Boolean(slug.value)&&slug.value!==last;});
 title.addEventListener('input',()=>{if(!manual||slug.value===last){last=generate(title.value);slug.value=last;}});
})();
