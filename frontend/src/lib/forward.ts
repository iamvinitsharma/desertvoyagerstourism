/** Shared helper for the website's form endpoints: forward to the admin API, or keep locally when it is offline. */
import { dataSource, postApi } from './data';
import { newRef, save } from './store';

export const json = (body: unknown, status = 200) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

export async function readBody(request: Request): Promise<Record<string, any> | null> {
  try { const b = await request.json(); return b && typeof b === 'object' ? b : null; } catch { return null; }
}

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const PHONE = /^[+\d][\d\s()-]{6,}$/;

/** Forward to the admin. If it can't be reached, store the request in .data/ so nothing is lost. */
export async function forward(path: string, b: Record<string, any>, label: string) {
  if (typeof b.website === 'string' && b.website.trim()) return json({ ok: true, ref: 'DV-OK' }); // honeypot
  if (dataSource() === 'api') {
    try {
      const { status, data } = await postApi(path, b);
      return json(data, status);
    } catch { /* fall through to local storage */ }
  }
  const name = String(b.name ?? '').trim(), email = String(b.email ?? '').trim(), phone = String(b.phone ?? '').trim();
  if (!name) return json({ ok: false, error: 'Please enter your name' }, 422);
  if (!EMAIL.test(email)) return json({ ok: false, error: 'Please enter a valid email' }, 422);
  if (!PHONE.test(phone)) return json({ ok: false, error: 'Please enter a valid phone number' }, 422);
  const ref = newRef('DV');
  await save('enquiries', { ref, createdAt: new Date().toISOString(), type: label, status: 'new', request: b });
  return json({ ok: true, ref, total: 0, offline: true });
}
