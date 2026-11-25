(() => {
  'use strict';
  document.querySelectorAll('[data-google-connect]').forEach(form=>form.addEventListener('submit',async event=>{
    event.preventDefault();const button=form.querySelector('button'),status=form.querySelector('[data-connect-status]');button.disabled=true;
    try{
      const response=await fetch(form.action,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json'},body:new FormData(form)});
      if(!response.ok||!(response.headers.get('content-type')||'').includes('application/json'))throw new Error('Connection unavailable. Reload and check Google configuration.');
      const data=await response.json(),url=new URL(data.authorization);
      if(url.protocol!=='https:'||url.hostname!=='accounts.google.com'||url.pathname!=='/o/oauth2/v2/auth')throw new Error('Unexpected authorization destination.');
      window.location.assign(url.href);
    }catch(error){status.textContent=error.message;button.disabled=false;}
  }));
})();
