// Turns the client's WhatsApp content file ("DVT-WhatsApp tour.txt") into structured JSON for ClientContentSeeder.
// Usage: node parse-client-content.mjs "<path to txt>"  →  writes ../client-content.json
// Sections marked "Vinit only — keep off the public page" go to internal notes / settings, never to public text.
import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const src = readFileSync(process.argv[2], 'utf8').replace(/\r/g, '');
const out = join(dirname(fileURLToPath(import.meta.url)), '..', 'client-content.json');
// Team-only notes (prices to confirm, supplier checks) go to a separate file that is NOT committed (public repo)
const notesOut = join(dirname(fileURLToPath(import.meta.url)), '..', 'client-notes.json');

const blocks = src.split(/\n━+\n/).map(b => b.trim()).filter(Boolean);
const sentences = t => (t.match(/[^.!?]+[.!?]+|[^.!?]+$/g) || []).map(s => s.trim()).filter(Boolean);
const clean = s => s.replace(/\s+/g, ' ').replace(/\.\.$/, '.').trim();

const items = [];
for (const b of blocks) {
  const head = b.match(/^\*([A-Z]?\d+) • (.+?)\*/);
  if (!head || head[1] === '00') continue;
  const [, code, title] = head;
  // split into "*Section*" chunks; text before the first section is the intro / facts line
  const parts = b.slice(head[0].length).split(/\n\*([^*\n]+)\*\n/);
  const intro = parts[0].trim();
  const sec = {};
  for (let i = 1; i < parts.length; i += 2) sec[parts[i].trim()] = (parts[i + 1] || '').trim();

  const item = { code, title, intro };
  const isFacts = /•/.test(intro) && !/[.?!]$/.test(intro);
  if (isFacts) item.facts = intro.split('•').map(s => s.trim()).filter(Boolean);
  item.overview = clean(sec['Overview'] || (!isFacts ? intro : ''));

  if (sec['Experience & itinerary']) {
    item.itinerary = sec['Experience & itinerary'].split('\n').map(l => l.replace(/^•\s*/, '').trim()).filter(Boolean)
      .map(l => { const [t, ...rest] = l.split(' — '); return { title: t.trim(), text: rest.join(' — ').trim() }; });
  }
  if (sec['What the package covers']) item.covers = sentences(sec['What the package covers'].replace(/\n/g, ' ')).map(clean);
  if (sec['Pickup & visitor information']) item.pickup = sentences(sec['Pickup & visitor information'].replace(/\n/g, ' ')).map(clean);
  if (sec['FAQ']) {
    const lines = sec['FAQ'].split('\n').map(l => l.trim()).filter(Boolean);
    item.faqs = [];
    for (const l of lines) {
      if (/\?$/.test(l)) item.faqs.push({ q: l, a: '' });
      else if (item.faqs.length) item.faqs.at(-1).a = clean(`${item.faqs.at(-1).a} ${l}`);
    }
  }
  if (sec['Booking & cancellation']) item.booking = clean(sec['Booking & cancellation'].replace(/\n/g, ' '));
  if (sec['Booking options']) item.bookingOptions = clean(sec['Booking options'].replace(/\n/g, ' '));
  if (sec['Details for your quote']) item.quoteDetails = clean(sec['Details for your quote'].replace(/\n/g, ' '));

  const priv = sec['Vinit only — keep off the public page'] || '';
  const notes = [];
  for (const l of priv.split('\n').map(x => x.trim()).filter(Boolean)) {
    let m;
    if ((m = l.match(/^SEO title — (.+)/))) item.seoTitle = m[1].trim();
    else if ((m = l.match(/^(?:Meta description|SEO summary) — (.+)/))) item.seoDescription = clean(m[1]);
    else if ((m = l.match(/^Cover(?: image)? — (.+)/))) item.coverHint = m[1].trim();
    else if ((m = l.match(/^Related products — (.+)/))) item.related = m[1].split(',').map(s => s.trim());
    else if ((m = l.match(/^Button — (.+)/))) item.button = m[1].trim();
    else notes.push(l);
  }
  item.internal = notes.join('\n');
  item.unpublished = /keep unpublished/i.test(priv);
  item.priceUnconfirmed = /\b(preview|brochure|confirm price)\b/i.test(priv);
  items.push(item);
}

const notes = Object.fromEntries(items.map(i => [i.code, [i.internal, i.coverHint ? `Cover photo: ${i.coverHint}` : ''].filter(Boolean).join('\n')]));
for (const i of items) { delete i.internal; delete i.coverHint; }
writeFileSync(out, JSON.stringify(items, null, 2) + '\n');
writeFileSync(notesOut, JSON.stringify(notes, null, 2) + '\n');
console.log(`${items.length} items → ${out} (+ team notes → ${notesOut}, not committed)`);
