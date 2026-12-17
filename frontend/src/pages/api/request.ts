import type { APIRoute } from 'astro';
import { forward, json, readBody } from '../../lib/forward';

/** Transfer / chauffeur, customised tour and contact requests. */
export const POST: APIRoute = async ({ request }) => {
  const b = await readBody(request);
  if (!b || !['transfer', 'custom', 'contact'].includes(b.kind)) return json({ ok: false, error: 'Invalid request' }, 400);
  return forward('/requests', b, b.kind);
};
