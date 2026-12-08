(() => {
  const source=document.getElementById('care-newsletter-config');if(!source)return;
  const c=JSON.parse(source.textContent),en=c.lang==='en';
  const words=en?{title:'Stay in touch',email:'Email address',name:'First name (optional)',consent:'I would like to receive the requested content and further emails. I can unsubscribe at any time. ',privacy:'Privacy policy',send:'Subscribe',sending:'Sending your registration…',failed:'Your registration could not be sent. Please try again; your entries have been kept.',close:'Close'}:{title:'In Verbindung bleiben',email:'E-Mail-Adresse',name:'Vorname (optional)',consent:'Ich möchte die angeforderten Inhalte und weitere E-Mails erhalten. Ich kann mich jederzeit abmelden. ',privacy:'Datenschutzerklärung',send:'Anmelden',sending:'Deine Anmeldung wird gesendet …',failed:'Deine Anmeldung konnte nicht gesendet werden. Bitte versuche es erneut. Deine Eingaben bleiben erhalten.',close:'Schließen'};
  Object.assign(words,{title:c.copy?.title||words.title,send:c.copy?.button||words.send,consent:c.copy?.consent||words.consent});
  const el=(tag,text)=>{const n=document.createElement(tag);if(text)n.textContent=text;return n;};
  function mount(host){
    if(host.dataset.ready)return;host.dataset.ready='true';host.replaceChildren();
    const form=el('form');form.method='post';form.action='https://app.kit.com/forms/'+c.formId+'/subscriptions';
    for(const [name,type,title] of [['email_address','email',words.email],['fields[first_name]','text',words.name]]){const label=el('label',title),input=el('input');input.name=name;input.type=type;input.required=type==='email';input.autocomplete=type==='email'?'email':'given-name';label.append(input);form.append(label);}
    const label=el('label');label.className='care-newsletter-consent';const checkbox=el('input');checkbox.type='checkbox';checkbox.required=true;
    const text=el('span',words.consent+' '),privacy=el('a',words.privacy);privacy.href=c.paths.privacy;text.append(privacy);label.append(checkbox,text);form.append(label);
    const button=el('button',words.send);button.type='submit';const status=el('p');status.className='care-newsletter-status';status.setAttribute('role','status');form.append(button,status);host.append(form);
    let sending=false;
    form.addEventListener('submit',async event=>{
      event.preventDefault();if(sending||!form.reportValidity())return;sending=true;button.disabled=true;form.setAttribute('aria-busy','true');status.textContent=words.sending;
      const body=new FormData(form);if(c.consentField)body.set('fields['+c.consentField+']','yes');
      const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),20000);
      try{
        const response=await fetch(form.action,{method:'POST',body,headers:{Accept:'application/json'},credentials:'omit',signal:controller.signal});const result=await response.json();
        if(!response.ok||result.status==='error'||result.success===false||(result.errors&&Object.keys(result.errors).length)||!(result.status==='success'||result.success===true||result.subscription))throw Error('Rejected');
        location.assign(c.paths.received);
      }catch{status.textContent=words.failed;sending=false;button.disabled=false;form.removeAttribute('aria-busy');}finally{clearTimeout(timeout);}
    });
  }
  document.querySelectorAll('.care-newsletter-form').forEach(mount);
  if(!c.popup)return;
  const key='care-newsletter-popup:'+c.formId;let shown=false,dialog,previousFocus,timer,marketing=false;
  function allowed(){
    if(!c.requireMarketingConsent)return true;
    try{const id=document.querySelector('script[data-policy-id]')?.dataset.policyId;if(id){const value=document.cookie.split(';').map(v=>v.trim()).find(v=>v.startsWith('_iub_cs-'+id+'='));if(value){const p=JSON.parse(decodeURIComponent(value.slice(value.indexOf('=')+1)));return p.purposes?.['5']===true||(!p.purposes&&p.consent===true);}}}catch{}
    return marketing;
  }
  function open(){
    if(shown||!allowed())return;try{if(localStorage.getItem(key)==='1')return;}catch{}
    const banner=document.querySelector('#iubenda-cs-banner');if(banner&&banner.getClientRects().length&&getComputedStyle(banner).visibility!=='hidden'){timer=setTimeout(open,300);return;}
    shown=true;try{localStorage.setItem(key,'1');}catch{}
    previousFocus=document.activeElement;dialog=el('dialog');dialog.className='care-newsletter-dialog';const close=el('button','×');close.type='button';close.setAttribute('aria-label',words.close);close.addEventListener('click',()=>dialog.close());
    const heading=el('h2',words.title);heading.id='care-newsletter-popup-heading';dialog.setAttribute('aria-labelledby',heading.id);const host=el('div');host.className='care-newsletter-form';dialog.append(close,heading,el('p',c.copy?.intro||''),host);document.body.append(dialog);mount(host);
    dialog.addEventListener('close',()=>previousFocus?.focus());dialog.addEventListener('click',event=>{if(event.target!==dialog)return;const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();});dialog.showModal();close.focus();
  }
  window.addEventListener('care:consent',event=>{clearTimeout(timer);marketing=event.detail?.marketing===true;if(marketing)timer=setTimeout(open,300);else dialog?.close();});
  if(allowed())timer=setTimeout(open,300);
})();
