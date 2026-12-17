import type { APIRoute } from 'astro';
import { tours, categories, productHref } from '../data/tours';
import { posts } from '../data/blog';
import { pages } from '../data/content';

/** XML sitemap: static pages, categories, products, blog posts and CMS pages (published only). */
export const GET: APIRoute = ({ site, url }) => {
  const origin = (site ?? url).origin + (import.meta.env.BASE_URL || '/').replace(/\/$/, '');
  const paths = new Set<string>([
    '/', '/tours', '/tickets', '/transportation', '/airport-layover-tours', '/customised-tours', '/about-us', '/contact-us', '/blog',
    ...categories.filter(c => c.count > 0 && c.href.startsWith('/category/')).map(c => c.href),
    ...tours.map(productHref),
    ...posts.map(p => `/blog/${p.slug}`),
    ...Object.keys(pages).filter(k => !['about-us', 'contact-us', 'customised-tours'].includes(k)).map(k => `/${k}`),
  ]);
  const body = `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${
    [...paths].map(p => `  <url><loc>${origin}${p}</loc></url>`).join('\n')}\n</urlset>\n`;
  return new Response(body, { headers: { 'Content-Type': 'application/xml; charset=utf-8' } });
};
