/** Per-product page content (gallery, itinerary, prices, booking options …). */
import sample from './sample.json';
import type { Tour } from './tours';

export type PriceKey = 'adult' | 'child' | 'infant';
export interface PriceRow { key: PriceKey; label: string; sub: string; price: number }
export interface Addon { key: string; label: string; sub?: string | null; price: number; per: 'booking' | 'person' }
export type StopKind = 'pickup' | 'guided' | 'visit' | 'photo' | 'drive' | 'scenic' | 'free' | 'dropoff';
export interface Details {
  gallery: string[];
  galleryAlt?: string[];
  overview: string[];
  features: { icon: string; label: string }[];
  inclusions: string[];
  exclusions: string[];
  itinerary: { kind?: StopKind; kinds?: StopKind[]; time: string; title: string; text: string }[];
  itineraryNote?: string | null;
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
  /** Main booking option (main button) and every option switched on for this product. */
  confirmation?: BookingOption;
  bookingOptions?: BookingOption[];
  deposit?: { type: 'percent' | 'fixed'; value: number } | null;
  paymentDeadline?: string | null;
  freeCancellationHours?: number | null;
  /** Minimum guests for the departure to run (smaller requests are accepted but not auto-confirmed). */
  minDeparture?: number | null;
  /** Weekdays the product never runs (0 = Sunday … 6 = Saturday). */
  closedWeekdays?: number[];
  /** VAT % already included in every price shown (prices from the API are VAT-inclusive). */
  vat?: number | null;
  /** Hand-picked related experiences (slugs, in order). */
  related?: string[];
  paymentLink?: boolean;
}

export type BookingOption = 'request' | 'reserve_pay_later' | 'deposit' | 'full_payment' | 'quote' | 'whatsapp';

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

export const STOP_LABEL: Record<StopKind, string> = {
  pickup: 'Hotel pickup', guided: 'Guided visit', visit: 'Visit', photo: 'Photo stop', drive: 'Drive past',
  scenic: 'Scenic drive', free: 'Free time', dropoff: 'Hotel drop-off',
};
