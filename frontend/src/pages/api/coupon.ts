import type { APIRoute } from 'astro';
import { dataSource, postApi } from '../../lib/data';
import { json, readBody } from '../../lib/forward';

/** Live coupon check for the booking forms. */
export const POST: APIRoute = async ({ request }) => {
  const b = await readBody(request);
  if (!b?.code) return json({ ok: false, error: 'Enter a coupon code' }, 422);
  if (dataSource() !== 'api') return json({ ok: false, error: 'Coupons can’t be checked right now. Add the code in your notes and we will apply it.' }, 503);
  try { const { status, data } = await postApi('/coupon', b); return json(data, status); }
  catch { return json({ ok: false, error: 'Coupons can’t be checked right now' }, 503); }
};
