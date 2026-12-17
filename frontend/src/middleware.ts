import { defineMiddleware } from 'astro:middleware';
import { ensureData } from './lib/data';
import { redirects } from './data/content';

// Load (cached) live data from the admin API before every page / endpoint renders,
// then apply 301/302 redirects managed in the admin (old WordPress URLs → new pages).
export const onRequest = defineMiddleware(async (context, next) => {
  await ensureData();
  if (!import.meta.env.PUBLIC_STATIC_PREVIEW) {
    const path = context.url.pathname.replace(/\/+$/, '') || '/';
    const r = redirects[path] ?? redirects[path + '/'];
    if (r?.to && r.to !== path) return context.redirect(r.to, (r.status === 302 ? 302 : 301));
  }
  return next();
});
