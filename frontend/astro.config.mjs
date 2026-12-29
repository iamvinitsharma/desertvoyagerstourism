// @ts-check
import { defineConfig } from 'astro/config';

import tailwindcss from '@tailwindcss/vite';
import node from '@astrojs/node';

// PAGES=true → static preview build for GitHub Pages (no server: forms/checkout run in demo mode).
// Default → server-rendered Node app (Hostinger Business / Cloud), so admin changes appear instantly.
// STATIC_SITE=true → live site on Hostinger (no Node there): static pages built from the admin API,
// served from public_html next to Laravel; forms post to the admin's /api on the same domain.
const pages = process.env.PAGES === 'true';
const staticSite = process.env.STATIC_SITE === 'true';

export default defineConfig(staticSite
  ? {
      site: 'https://desertvoyagerstourism.com',
      output: 'static',
      vite: { plugins: [tailwindcss()] },
    }
  : pages
  ? {
      site: 'https://iamvinitsharma.github.io',
      base: '/desertvoyagerstourism',
      output: 'static',
      vite: { plugins: [tailwindcss()] },
    }
  : {
      site: 'https://desertvoyagerstourism.com',
      output: 'server',
      vite: { plugins: [tailwindcss()] },
      adapter: node({ mode: 'standalone' }),
    });
