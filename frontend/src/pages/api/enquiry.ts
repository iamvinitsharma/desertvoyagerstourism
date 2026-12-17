import type { APIRoute } from 'astro';
import { tours } from '../../data/tours';
import { getDetails } from '../../data/details';
import { newRef, save } from '../../lib/store';
import { dayStatus, slotStatus, isoDate } from '../../lib/availability';
import { dataSource, postApi } from '../../lib/data';

const json = (body: unknown, status = 200) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

const str = (v: unknown, max = 200) => (typeof v === 'string' ? v.trim().slice(0, max) : '');
const int = (v: unknown, min: number, max: number) => {
  const n = Math.floor(Number(v)); return Number.isFinite(n) ? Math.max(min, Math.min(max, n)) : min;
};

/** Booking request for a tour or tickets — no payment. Totals are recomputed here, never trusted from the browser. */
export const POST: APIRoute = async ({ request }) => {
  let b: Record<string, unknown>;
  try { b = await request.json(); } catch { return json({ ok: false, error: 'Invalid request' }, 400); }
  if (str(b.website)) return json({ ok: true, ref: 'DV-OK' }); // honeypot: silently accept bots

  // Connected to the admin: save the request there (it validates and recomputes the total).
  if (dataSource() === 'api') {
    try {
      const { status, data } = await postApi('/enquiries', b);
      return json(data, status);
    } catch {
      return json({ ok: false, error: 'Our booking system is busy right now. Please try again or message us on WhatsApp' }, 503);
    }
  }

  const tour = tours.find(t => t.slug === str(b.slug));
  if (!tour) return json({ ok: false, error: 'Experience not found' }, 404);
  const isTicket = tour.type === 'ticket';

  const name = str(b.name, 100), email = str(b.email, 150), phone = str(b.phone, 40), date = str(b.date, 10);
  if (!name || !phone) return json({ ok: false, error: 'Name and WhatsApp number are required' }, 422);
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return json({ ok: false, error: 'Please enter a valid email' }, 422);
  if (!/^[+\d][\d\s()-]{6,}$/.test(phone)) return json({ ok: false, error: 'Please enter a valid phone number' }, 422);
  const tmr = new Date(); tmr.setDate(tmr.getDate() + (isTicket ? 0 : 1)); // tours: book a day ahead
  const minIso = isoDate(tmr);
  if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || date < minIso) return json({ ok: false, error: 'Please choose a valid future date' }, 422);
  if (dayStatus(tour.slug, date, minIso) === 'soldout') return json({ ok: false, error: 'Sorry, that date is fully booked. Please choose another date' }, 409);

  const d = getDetails(tour);
  const time = str(b.time, 10);
  if (isTicket && d.timeSlots.length) {
    if (!d.timeSlots.includes(time)) return json({ ok: false, error: 'Please choose a visit time' }, 422);
    if (slotStatus(tour.slug, date, time) === 'soldout') return json({ ok: false, error: 'That time slot is sold out. Please pick another time' }, 409);
  }
  const qty = { adult: int(b.adult, 1, 30), child: int(b.child, 0, 30), infant: int(b.infant, 0, 30) };
  const addonKeys = Array.isArray(b.addons) ? b.addons.map(x => String(x)) : [];
  const addons = isTicket ? [] : d.addons.filter(a => addonKeys.includes(a.key));
  const pax = qty.adult + qty.child;
  const total =
    d.prices.reduce((s, p) => s + p.price * qty[p.key], 0) +
    addons.reduce((s, a) => s + (a.per === 'person' ? a.price * pax : a.price), 0);

  const ref = newRef('DV');
  await save('enquiries', {
    ref, createdAt: new Date().toISOString(), status: 'new',
    tour: { slug: tour.slug, title: tour.title, type: tour.type }, date, time: time || null, qty, addons: addons.map(a => a.key),
    estimatedTotal: total, currency: 'AED',
    customer: { name, email, phone, hotel: str(b.hotel), notes: str(b.notes, 1000) },
  });
  // TODO (backend): email the team + customer, push to admin, WhatsApp notification.

  return json({ ok: true, ref, tour: tour.title, total });
};
