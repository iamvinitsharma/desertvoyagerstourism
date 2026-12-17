/** Structured data helpers (schema.org JSON-LD) for product, category and FAQ pages. */
import type { Tour, Category } from '../data/tours';
import type { Details } from '../data/details';
import { getCategory, productHref } from '../data/tours';

export const absUrl = (origin: string, path?: string | null) => (path ? (path.startsWith('http') ? path : origin + path) : undefined);

export function productLd(origin: string, t: Tour, d: Details) {
  const url = origin + productHref(t);
  const offers = t.onRequest ? undefined : {
    '@type': 'Offer', price: t.price, priceCurrency: 'AED', availability: 'https://schema.org/InStock', url,
  };
  const base: Record<string, unknown> = {
    '@context': 'https://schema.org',
    '@type': t.type === 'ticket' ? 'Product' : 'TouristTrip',
    name: t.title,
    description: (t.seo?.description || d.overview[0] || t.highlights.join(', ')).slice(0, 300),
    image: d.gallery.slice(0, 5).map(g => absUrl(origin, g)),
    url,
    provider: { '@id': `${origin}/#business` },
    ...(offers ? { offers } : {}),
    ...(t.reviews > 0 ? { aggregateRating: { '@type': 'AggregateRating', ratingValue: t.rating, reviewCount: t.reviews } } : {}),
  };
  if (t.type === 'tour' && d.itinerary.length) {
    base.itinerary = { '@type': 'ItemList', itemListElement: d.itinerary.map((s, i) => ({ '@type': 'ListItem', position: i + 1, item: { '@type': 'TouristAttraction', name: s.title } })) };
  }
  if (t.type === 'ticket') base.brand = { '@type': 'Brand', name: 'Desert Voyagers Tourism' };
  return base;
}

export function breadcrumbLd(origin: string, items: { name: string; href: string }[]) {
  return {
    '@context': 'https://schema.org', '@type': 'BreadcrumbList',
    itemListElement: items.map((x, i) => ({ '@type': 'ListItem', position: i + 1, name: x.name, item: origin + x.href })),
  };
}

export function faqLd(faqs: { q: string; a: string }[]) {
  return faqs.length ? {
    '@context': 'https://schema.org', '@type': 'FAQPage',
    mainEntity: faqs.map(f => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } })),
  } : null;
}

/** Breadcrumb trail for a product: Home › (parent) › category › product. */
export function productCrumbs(t: Tour) {
  const cat = getCategory(t.category);
  const parent = cat?.parent ? getCategory(cat.parent) : null;
  return [{ name: 'Home', href: '/' }, ...(parent ? [{ name: parent.name, href: parent.href }] : []),
    ...(cat ? [{ name: cat.name, href: cat.href }] : []), { name: t.title, href: productHref(t) }];
}

export const categoryCrumbs = (c: Category) => {
  const parent = c.parent ? getCategory(c.parent) : null;
  return [{ name: 'Home', href: '/' }, ...(parent ? [{ name: parent.name, href: parent.href }] : []), { name: c.name, href: c.href }];
};
