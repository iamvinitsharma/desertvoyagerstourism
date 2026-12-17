import type { APIRoute } from 'astro';
import { forward, json, readBody } from '../../lib/forward';

/** Booking request for a tour, safari, ticket or airport layover. No payment; the admin recomputes the price. */
export const POST: APIRoute = async ({ request }) => {
  const b = await readBody(request);
  if (!b) return json({ ok: false, error: 'Invalid request' }, 400);
  return forward('/enquiries', b, 'booking');
};
