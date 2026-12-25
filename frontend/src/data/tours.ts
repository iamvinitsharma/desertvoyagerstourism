/**
 * Catalogue: categories (with subcategories) and products.
 * Starts from src/data/sample.json (a snapshot of the admin API) and is replaced in place by
 * live admin data on every request (src/lib/data.ts). Regenerate the snapshot with
 * `node scripts/snapshot-api.mjs`.
 */
import sample from './sample.json';

export type ProductType = 'tour' | 'ticket';
export type Pricing = 'per_person' | 'per_group' | 'per_ticket' | 'duration' | 'on_request';

export interface Category {
  slug: string;
  name: string;
  icon: string;
  blurb?: string | null;
  description?: string | null;
  color?: string | null;
  image?: string | null;
  imageAlt?: string | null;
  href: string;               // /category/slug, or a landing page (e.g. /transportation)
  parent?: string | null;     // parent slug for subcategories
  showInMenu: boolean;
  count: number;              // published products in this category
  sort: number;
  seo?: { title?: string | null; description?: string | null };
}

export interface Tour {
  slug: string;
  type: ProductType;
  title: string;
  category: string;           // main category slug
  categories: string[];       // every category this product appears in (incl. parents)
  location: string;
  image?: string | null;
  imageAlt?: string | null;
  duration: string;
  timing?: string | null;
  price: number;              // "from" price in AED (0 when on request)
  onRequest: boolean;
  vatIncluded?: boolean;
  priceNote?: string | null;
  oldPrice?: number | null;
  rating: number;
  reviews: number;
  badge?: string | null;
  featured: boolean;
  featuredOrder: number;
  pickup: boolean;
  instant: boolean;
  style?: string | null;      // private | small-group | shared | self-guided
  pricing: Pricing;
  bookingForm: 'standard' | 'ticket' | 'layover';
  highlights: string[];
  seo?: { title?: string | null; description?: string | null };
}

const strip = (p: any): Tour => { const { details: _d, ...t } = p; return t; };

/** Categories with no published experiences are hidden everywhere (no empty pages or "0 experiences").
 *  Categories with their own landing page (transportation, tickets, layovers) always stay. */
export const hasContent = (c: Category) => c.count > 0 || !c.href.startsWith('/category/');
export const categories: Category[] = (structuredClone(sample.catalog.categories) as Category[]).filter(hasContent);
export const tours: Tour[] = (sample.catalog.products as any[]).map(strip);

/* ---- Helpers ---- */
export const topCategories = () => categories.filter(c => !c.parent).sort((a, b) => a.sort - b.sort);
export const subcategories = (slug: string) => categories.filter(c => c.parent === slug).sort((a, b) => a.sort - b.sort);
export const getCategory = (slug: string) => categories.find(c => c.slug === slug);
export const inCategory = (slug: string) => tours.filter(t => t.categories.includes(slug));
export const productHref = (t: Pick<Tour, 'type' | 'slug'>) => `/${t.type === 'ticket' ? 'tickets' : 'tours'}/${t.slug}`;
/** Featured products in the admin's display order. */
export const featuredTours = () => tours.filter(t => t.featured).sort((a, b) => (a.featuredOrder || 999) - (b.featuredOrder || 999));

export const STYLE_LABEL: Record<string, string> = { private: 'Private', 'small-group': 'Small group', shared: 'Shared', 'self-guided': 'Entry ticket' };
export const priceUnit = (t: Tour) => ({
  per_person: 'per person', per_group: t.style === 'private' ? 'per private group' : 'per vehicle', per_ticket: 'per adult', duration: 'per group', on_request: '',
} as Record<string, string>)[t.pricing] ?? 'per person';
/** Prominent group label, e.g. "Small Group – Max 12 Guests" / "Private Tour – Exclusively for Your Group". */
export const groupBadge = (t: Tour, maxGuests?: number | null) =>
  t.style === 'private' ? 'Private Tour – Exclusively for Your Group'
  : t.style === 'small-group' ? `Small Group${maxGuests ? ` – Max ${maxGuests} Guests` : ''}`
  : null;
/** Small line under a price, e.g. "Up to 4 guests · VAT included". */
export const priceSub = (t: Tour) => [t.priceNote, t.vatIncluded ? 'VAT included' : null].filter(Boolean).join(' · ');

/** AED amount; keeps fils when the price has them (e.g. AED 178.50 incl. VAT). */
export const formatAED = (n: number) => `AED ${Number.isInteger(Math.round(n * 100) / 100) ? Math.round(n).toLocaleString('en-AE') : n.toLocaleString('en-AE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
export const discountPct = (_t: Tour) => 0; // no discounts shown (genuine prices only)

export async function getTours(filter?: { type?: ProductType; category?: string; featured?: boolean }) {
  return tours.filter(t =>
    (!filter?.type || t.type === filter.type) &&
    (!filter?.category || t.categories.includes(filter.category)) &&
    (filter?.featured === undefined || t.featured === filter.featured));
}
export async function getCategories() { return categories; }
