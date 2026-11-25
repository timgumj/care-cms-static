import {CARE_CMS_ORIGIN} from '$app/env/private';
export async function handle({ event, resolve }) {
  let page = '';
  const response = await resolve(event, {
    transformPageChunk({ html, done }) {
      page += html;
      if (!done) return '';
      const classes = (event.locals.bodyClass || '').replace(/[^a-zA-Z0-9_\- ]/g, '');
      const c=event.locals.consent;
      if(c?.provider==='iubenda'){
        const site=Number(c.siteId),policy=Number(c.cookiePolicyId),url=String(c.cookiePolicyUrl).replace(/[&"<>]/g,c=>({'&':'&amp;','"':'&quot;','<':'&lt;','>':'&gt;'}[c]));
        page=page.replace('<head>',`<head><meta name="care-consent-provider" content="iubenda"><script src="/theme/js/consent-config.js" data-site-id="${site}" data-policy-id="${policy}" data-policy-url="${url}" data-lang="de"></script><script src="https://cdn.iubenda.com/cs/iubenda_cs.js" charset="UTF-8" async></script>`);
      }
      // This renderer has no image load handlers; omit Svelte's inline capture attributes under strict CSP.
      page=page.replace(/ on(?:load|error)="this\.__e=event"/g,'');
      const locale=(event.locals.locale||'de-CH').replace(/[^a-zA-Z-]/g,'');
      return page.replace(/<html lang="[^"]*">/,`<html lang="${locale}">`).replace('<body id="top">', `<body id="top" class="${classes}">`);
    }
  });
  const scripts=response.headers.get('Content-Security-Policy')?.match(/(?:^|;)\s*script-src ([^;]+)/)?.[1] || "'self'";
  response.headers.set('Cache-Control', 'no-store');
  response.headers.set('X-Robots-Tag', event.locals.seo?.robots||'noindex,nofollow');
  response.headers.set('Referrer-Policy', 'no-referrer');
  const cms=/^http:\/\/127\.0\.0\.1:[0-9]{4,5}$/.test(CARE_CMS_ORIGIN||'')?CARE_CMS_ORIGIN:"'none'";
  const allowedProviders=['https://open.spotify.com/embed/','https://www.youtube.com/embed/','https://www.youtube-nocookie.com/embed/','https://platform.thinkific.com/videoproxy/'];
  const providers=(event.locals.embedFrameSources||[]).filter(source=>allowedProviders.includes(source));
  const cmp=event.locals.consent?.provider==='iubenda'?' https://*.iubenda.com':'';
  response.headers.set('Content-Security-Policy', `default-src 'none'; script-src ${scripts}${cmp}; style-src 'self' 'unsafe-inline'${cmp}; img-src 'self' https: data:; font-src 'self'${cmp}; media-src 'self'; connect-src 'self'${cmp}; frame-src 'self' ${providers.join(' ')}${cmp}; form-action 'none'; base-uri 'none'; frame-ancestors ${cms}`);
  return response;
}
