(()=>{
 const root=document.getElementById('care-options-config');if(!root)return;const options=JSON.parse(root.textContent);
 if(options.backToTop&&!document.querySelector('.back-to-top,.scroll-to-top,#back-to-top,#scroll-top,.et_pb_scroll_top,[data-back-to-top]')){
  const button=document.createElement('button');button.type='button';button.className='care-back-to-top';button.textContent='↑';button.title=button.ariaLabel=document.documentElement.lang.startsWith('de')?'Nach oben':'Back to top';button.style.cssText='position:fixed;right:22px;bottom:22px;z-index:90;width:42px;height:42px;border:1px solid currentColor;background:#fff;color:#111;font-size:24px;cursor:pointer';button.hidden=true;button.addEventListener('click',()=>scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'}));document.body.append(button);const update=()=>button.hidden=scrollY<400;addEventListener('scroll',update,{passive:true});update();
 }
 if(options.maps){let loading=false;const load=()=>{if(loading||window.google?.maps)return;loading=true;window.careMapsReady=()=>dispatchEvent(new CustomEvent('care:maps-ready'));const script=document.createElement('script');script.async=true;script.src='https://maps.googleapis.com/maps/api/js?key='+encodeURIComponent(options.mapsKey)+'&loading=async&callback=careMapsReady';script.onerror=()=>{loading=false;dispatchEvent(new CustomEvent('care:maps-error'));};document.head.append(script);};
  if(document.querySelector('meta[name=care-consent-provider]')){addEventListener('care:consent',e=>{if(e.detail?.experience)load();});try{const id=Number(document.querySelector('script[data-policy-id]')?.dataset.policyId),prefix='_iub_cs-'+id+'=',entry=document.cookie.split(';').map(v=>v.trim()).find(v=>v.startsWith(prefix));if(entry){const p=JSON.parse(decodeURIComponent(entry.slice(prefix.length)));if(Number(p.id)===id&&(p.purposes?.['3']===true||(!p.purposes&&p.consent===true)))load();}}catch{}}
  else load();
 }
})();
