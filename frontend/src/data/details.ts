/** Per-product page content (gallery, itinerary, prices, booking options …). */
import sample from './sample.json';
import type { Tour } from './tours';

export type PriceKey = 'adult' | 'child' | 'infant';
export interface PriceRow { key: PriceKey; label: string; sub: string; price: number }
export interface Addon { key: string; label: string; sub?: string | null; price: number; per: 'booking' | 'person' }
export type StopKind = 'guided' | 'photo' | 'drive' | 'free';
export interface Details {
  gallery: string[];
  galleryAlt?: string[];
  overview: string[];
  features: { icon: string; label: string }[];
  inclusions: string[];
  exclusions: string[];
  itinerary: { kind?: StopKind; time: string; title: string; text: string }[];
  pickup?: { areas: string; time: string; note?: string } | null;
  info: string[];
  dressCode?: string | null;
  cancellation: string[];
  faqs: { q: string; a: string }[];
  language: string;
  groupType: string;
  prices: PriceRow[];
  groupPrices: { key: string; label: string; vehicle?: string | null; maxPax: number; price: number }[];
  packages: { key: string; label: string; hours?: number | null; price: number }[];
  ticketOptions: { key: string; label: string; adult: number; child: number; infant: number }[];
  seasonal: { from: string; to: string; type: 'fixed' | 'percent'; value: number }[];
  addons: Addon[];
  timeSlots: string[];
  minGuests: number;
  maxGuests?: number | null;
  minNoticeDays?: number;
  cutoffHours?: number;
  confirmation?: 'request' | 'reserve_pay_later' | 'whatsapp';
  paymentLink?: boolean;
}

const sampleDetails: Record<string, Details> = Object.fromEntries((sample.catalog.products as any[]).map(p => [p.slug, p.details]));
let live: Record<string, Details> | null = null;
export function setLiveDetails(d: Record<string, Details> | null) { live = d; }

const empty = (t: Tour): Details => ({
  gallery: t.image ? [t.image] : [], overview: [], features: [], inclusions: [], exclusions: [], itinerary: [], info: [],
  cancellation: [], faqs: [], language: 'English', groupType: '', prices: [{ key: 'adult', label: 'Adult', sub: 'Age 12+', price: t.price }],
  groupPrices: [], packages: [], ticketOptions: [], seasonal: [], addons: [], timeSlots: [], minGuests: 1,
});

export function getDetails(t: Tour): Details {
  return live?.[t.slug] ?? sampleDetails[t.slug] ?? empty(t);
}

export const STOP_LABEL: Record<StopKind, string> = { guided: 'Guided visit', photo: 'Photo stop', drive: 'Drive-through', free: 'Free time inside' };
