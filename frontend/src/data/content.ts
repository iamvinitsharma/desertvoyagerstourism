/** Homepage banners, FAQs, CMS pages, redirects and transportation (admin-managed). */
import sample from './sample.json';

export interface Banner { eyebrow?: string | null; title: string; subtitle?: string | null; image: string; imageAlt: string; buttons: { label: string; href: string }[] }
export interface Faq { q: string; a: string }
export interface CmsPage { title: string; heading: string; html: string; seo?: { title?: string | null; description?: string | null } }
export interface Vehicle {
  id: number; slug: string; name: string; class?: string | null; seats?: number | null; luggage?: number | null;
  description?: string | null; features: string[]; services: string[]; exterior: string[]; interior: string[];
  rates: { hourly: number; halfDay: number; fullDay: number; fullDayDubai?: number; extraHour?: number };
}
export interface TransportService { slug: string; title: string; summary?: string | null; description?: string | null; icon: string; image?: string | null; pricing: 'route' | 'hourly' | 'quote' }
export interface TransferRoute { id: number; from: string; to: string; duration?: string | null; prices: { vehicleId: number; oneWay: number; roundTrip: number }[] }

const c = sample.content as any;
export const banners: Banner[] = structuredClone(c.banners);
export const faqs: Record<string, Faq[]> = structuredClone(c.faqs);
export const pages: Record<string, CmsPage> = structuredClone(c.pages);
export const redirects: Record<string, { to: string; status: number }> = structuredClone(c.redirects);
export const transport: { services: TransportService[]; vehicles: Vehicle[]; routes: TransferRoute[] } = structuredClone(sample.catalog.transport as any);

const fill = (o: Record<string, unknown>, v: Record<string, unknown>) => { for (const k of Object.keys(o)) delete o[k]; Object.assign(o, v); };
/** Replace everything in place with live admin data (called by src/lib/data.ts). */
export function setContent(catalog: any, content: any) {
  banners.splice(0, banners.length, ...(content.banners ?? []));
  fill(faqs, content.faqs ?? {});
  fill(pages, content.pages ?? {});
  fill(redirects, Array.isArray(content.redirects) ? {} : content.redirects ?? {});
  transport.services = catalog.transport?.services ?? [];
  transport.vehicles = catalog.transport?.vehicles ?? [];
  transport.routes = catalog.transport?.routes ?? [];
}
