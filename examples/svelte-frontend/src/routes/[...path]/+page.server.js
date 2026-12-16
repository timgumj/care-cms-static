import { error } from '@sveltejs/kit';
import { readPage } from '#lib/content.server.js';

export const trailingSlash = 'always';

export async function load({ url, locals, request }) {
  const data = await readPage(url.pathname, url.searchParams,request.headers.get('cookie')||'');
  if (!data) error(404, 'This page is outside the Care CMS demo, or the draft link has expired.');
  locals.bodyClass = data.template.bodyClass;
  locals.embedFrameSources = data.template.embedFrameSources || [];
  locals.consent = data.preview ? null : data.template.consent;
  locals.seo = data.seo;
  locals.locale = data.seo?.locale||data.locale;
  return data;
}
