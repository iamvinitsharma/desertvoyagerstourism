/**
 * Live data from the Laravel admin API, with src/data/sample.json (an API snapshot) as fallback.
 *
 * The shared arrays/objects exported by src/data/*.ts are updated IN PLACE, so every component
 * keeps importing them as before. src/middleware.ts calls ensureData() before each request;
 * results are cached for 30 seconds.
 */
import sample from '../data/sample.json';
import { tours, categories, hasContent, type Tour, type Category } from '../data/tours';
import { setLiveDetails, type Details } from '../data/details';
import { reviews, reels, reviewSummary } from '../data/reviews';
import { posts } from '../data/blog';
import { site } from '../data/site';
import { setContent } from '../data/content';
import { STATIC_PREVIEW } from './preview';

export const API_URL = (process.env.API_URL || import.meta.env.API_URL || 'http://127.0.0.1:8000/api').replace(/\/$/, '');
const TTL = 30_000;

let source: 'api' | 'sample' = 'sample';
let loadedAt = 0;
let inflight: Promise<void> | null = null;
let warned = false;

export const dataSource = () => source;

const replace = <T>(arr: T[], items: T[]) => { arr.splice(0, arr.length, ...items); };

async function getJson(path: string, timeout = 4000) {
  const res = await fetch(`${API_URL}${path}`, { signal: AbortSignal.timeout(timeout), headers: { Accept: 'application/json' } });
  if (!res.ok) throw new Error(`${path} → HTTP ${res.status}`);
  return res.json();
}

function apply(cat: any, content: any) {
  const details: Record<string, Details> = {};
  const list: Tour[] = cat.products.map((p: any) => { details[p.slug] = p.details; const { details: _d, ...t } = p; return t; });
  replace(categories, (cat.categories as Category[]).filter(hasContent));
  replace(tours, list);
  setLiveDetails(details);
  replace(reviews, content.reviews ?? []);
  replace(reels, content.reels ?? []);
  replace(posts, content.posts ?? []);
  Object.assign(reviewSummary, content.reviewSummary);
  Object.assign(site, cat.site);
  setContent(cat, content);
}

async function load() {
  try {
    const [cat, content] = await Promise.all([getJson('/catalog'), getJson('/content')]);
    apply(cat, content);
    source = 'api';
    warned = false;
  } catch (err) {
    if (!warned) { console.warn(`[data] Admin API unavailable (${(err as Error).message}). Using the built-in snapshot.`); warned = true; }
    if (source !== 'api') { apply(structuredClone(sample.catalog), structuredClone(sample.content)); source = 'sample'; } // keep last good live data
  }
  loadedAt = Date.now();
}

/** Make sure data is fresh (≤30s old). Safe to call on every request. */
export async function ensureData(): Promise<void> {
  if (STATIC_PREVIEW) return; // GitHub Pages preview always uses the snapshot
  if (Date.now() - loadedAt < TTL) return;
  inflight ??= load().finally(() => { inflight = null; });
  return inflight;
}

/** Live availability rules for one product (no cache), or null when offline. */
export async function getAvailability(slug: string): Promise<{ mode: 'live'; minNoticeDays: number; days: Record<string, string>; slots: Record<string, string> } | null> {
  if (source !== 'api') return null;
  try {
    const a = await getJson(`/availability/${encodeURIComponent(slug)}`, 3000);
    return { mode: 'live', minNoticeDays: a.minNoticeDays ?? 0, days: Array.isArray(a.days) ? {} : a.days || {}, slots: Array.isArray(a.slots) ? {} : a.slots || {} };
  } catch { return null; }
}

/** POST to the admin API (server-side only). Returns { status, data }. */
export async function postApi(path: string, body: unknown) {
  const res = await fetch(`${API_URL}${path}`, {
    method: 'POST', signal: AbortSignal.timeout(8000),
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body),
  });
  let data: any = null;
  try { data = await res.json(); } catch {}
  return { status: res.status, data: data ?? { ok: false, error: 'Unexpected response from booking system' } };
}
