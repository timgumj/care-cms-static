/* Manual consent blocking: media URLs are withheld by the publisher before paint.
   The CMP is asynchronous so its availability cannot block the page itself. */
(()=>{
 const script=document.currentScript,site=Number(script.dataset.siteId),policy=Number(script.dataset.policyId);
 window._iub=window._iub||[];
 const storedPreferences=()=>{
  try{const name='_iub_cs-'+policy+'=',cookie=document.cookie.split(';').map(s=>s.trim()).find(s=>s.startsWith(name));
   const value=cookie?JSON.parse(decodeURIComponent(cookie.slice(name.length))):{};
   return Number(value.id)===policy?value:{};
  }catch{return {};}
 };
 const sync=()=>{
  // getPreferences() also exposes unsaved changes in the customize dialog.
  // Release media only from the CMP's committed preference cookie.
  const preferences=storedPreferences();
  const permitted=purpose=>preferences.purposes?preferences.purposes[purpose]===true:preferences.consent===true;
  const experience=permitted('3');
  if(window._iub.cs?.api)document.querySelectorAll('.care-consent-status').forEach(e=>e.remove());
  document.querySelectorAll('iframe[data-care-embed-src]').forEach(frame=>{
   const url=frame.dataset.careEmbedSrc,placeholder=frame.parentElement.querySelector('.care-consent-placeholder');
   if(experience){if(frame.getAttribute('src')!==url)frame.src=url;frame.hidden=false;}
   else{if(frame.getAttribute('src')!=='about:blank')frame.src='about:blank';frame.hidden=true;}
   if(placeholder)placeholder.hidden=experience;
  });
  window.dispatchEvent(new CustomEvent('care:consent',{detail:{experience,analytics:permitted('4'),marketing:permitted('5')}}));
 };
 // iubenda callbacks can precede its preference-cookie commit.
 let retries=[];
 const refresh=()=>{retries.forEach(clearTimeout);retries=[0,100,500,1500].map(delay=>setTimeout(sync,delay));};
 window._iub.csConfiguration={countryDetection:true,enableFadp:true,gdprAppliesGlobally:false,lang:script.dataset.lang||'de',perPurposeConsent:true,siteId:site,cookiePolicyId:policy,cookiePolicyUrl:script.dataset.policyUrl,
  banner:{acceptButtonColor:script.dataset.color||'#087FC4',acceptButtonDisplay:true,closeButtonRejects:true,customizeButtonColor:'#979797',customizeButtonDisplay:true,explicitWithdrawal:true,listPurposes:true,position:'float-bottom-center',rejectButtonColor:script.dataset.color||'#087FC4',rejectButtonDisplay:true},
  callback:{onReady:refresh,onPreferenceExpressed:refresh,onPreferenceExpressedOrNotNeeded:refresh,onPreferenceChange:refresh,onConsentRejected:refresh}
 };
 // Local testing must not depend on the network's detected country.
 if(['127.0.0.1','localhost','::1'].includes(location.hostname))Object.assign(window._iub.csConfiguration,{countryDetection:false,gdprApplies:true});
 const ready=()=>{
  sync();new MutationObserver(refresh).observe(document.body,{childList:true,subtree:true});
  document.addEventListener('click',event=>{
   const button=event.target.closest('.iubenda-cs-preferences-link');if(!button||window._iub.cs?.api)return;
   event.preventDefault();
   if(!button.parentElement.querySelector('.care-consent-status')){const status=document.createElement('span');status.className='care-consent-status';status.setAttribute('role','status');status.textContent=script.dataset.lang==='en'?'Cookie settings are loading. Please try again shortly.':'Die Cookie-Einstellungen werden geladen. Bitte versuchen Sie es gleich erneut.';button.after(status);}
  });
  // The remotely configured CMP can commit its cookie after all callbacks.
  // Check for preference changes without loading any external resource.
  let previous='';
  const timer=setInterval(()=>{const state=JSON.stringify(storedPreferences());if(state!==previous){previous=state;sync();}},500);
  window.addEventListener('pagehide',()=>clearInterval(timer),{once:true});
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready,{once:true});else ready();
})();
