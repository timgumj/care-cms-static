(()=>{
 const form=document.querySelector('[data-entry-create]');if(!form)return;
 const title=form.elements.title,slug=form.elements.slug;let manual=Boolean(slug.value),last=slug.value;
 const generate=value=>value.toLowerCase().replace(/ä/g,'ae').replace(/ö/g,'oe').replace(/ü/g,'ue').replace(/ß/g,'ss')
  .normalize('NFKD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,100).replace(/-+$/,'');
 slug.addEventListener('input',()=>{manual=Boolean(slug.value)&&slug.value!==last;});
 title.addEventListener('input',()=>{if(!manual||slug.value===last){last=generate(title.value);slug.value=last;}});
 const patterns=form.elements.builderPattern;
 if(patterns){const cards=[...form.querySelectorAll('[data-layout-choice]')],kind=form.elements.kind;
 const sync=()=>{for(const option of patterns.options)if(option.dataset.kind)option.disabled=option.dataset.kind!==kind.value;if(patterns.selectedOptions[0]?.disabled)patterns.value='';for(const card of cards){card.hidden=!!card.dataset.kind&&card.dataset.kind!==kind.value;card.setAttribute('aria-pressed',String(card.dataset.layoutChoice===patterns.value));}};
 for(const card of cards)card.addEventListener('click',()=>{patterns.value=card.dataset.layoutChoice;sync();});patterns.addEventListener('change',sync);kind.addEventListener('change',sync);sync();}
})();
