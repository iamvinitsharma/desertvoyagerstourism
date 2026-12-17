// Saves the admin API data as the website's built-in fallback (src/data/sample.json).
// Used by the GitHub Pages preview and whenever the admin API is unreachable.
// Run: node scripts/snapshot-api.mjs   (API_URL defaults to http://127.0.0.1:8000/api)
import { writeFile } from 'node:fs/promises';

const API = (process.env.API_URL || 'http://127.0.0.1:8000/api').replace(/\/$/, '');
const get = async p => { const r = await fetch(API + p, { headers: { Accept: 'application/json' } }); if (!r.ok) throw new Error(`${p}: HTTP ${r.status}`); return r.json(); };

const [catalog, content] = await Promise.all([get('/catalog'), get('/content')]);
// Media from the admin's /storage/media/… are also shipped in public/images/tours/
let json = JSON.stringify({ catalog, content }, null, 1)
  .replace(/https?:\/\/[^"/]+\/storage\/media\//g, '/images/tours/');
await writeFile(new URL('../src/data/sample.json', import.meta.url), json + '\n');
console.log(`sample.json: ${catalog.categories.length} categories, ${catalog.products.length} products, ${catalog.transport.vehicles.length} vehicles, ${content.posts.length} posts`);
