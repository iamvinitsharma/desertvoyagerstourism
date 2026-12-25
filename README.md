# Desert Voyagers Tourism — Website

New website for Desert Voyagers Tourism LLC (Abu Dhabi), built to the client brief: sightseeing tours, desert safaris, private transfers & chauffeur services, theme parks & attraction tickets, airport layover tours, cruises & water activities, and customised tours.

- **Booking by request**: no payment gateway. Tours, safaris, tickets, layovers, transfers, customised tours and contact messages are sent as requests ("Request availability" / "Reserve now, pay later" / "Request a quote"); the team confirms on WhatsApp and can send a payment link on request.
- Requests appear in the admin under **Bookings › Booking requests**, with every form field, and can be exported to CSV.
- **No dummy content**: prices show only where the admin has a real price (otherwise "On request"); reviews and ratings appear only when genuine reviews are added.

## Structure

| Folder | What it is |
| --- | --- |
| `frontend/` | Astro 7 (server-rendered, Node adapter) + Tailwind CSS v4. Reads live data from the backend API (cached 30s); falls back to `src/data/sample.json` (a snapshot of the API) |
| `backend/` | Laravel 12 + Filament 5 admin + MySQL, plus the public API at `/api` |

### Website pages

| URL | Page |
| --- | --- |
| `/` | Homepage: the brief's 12 sections in order (each can be switched off in Site settings) |
| `/tours`, `/tickets`, `/category/{slug}` | All experiences, attraction tickets, category / subcategory pages |
| `/tours/{slug}`, `/tickets/{slug}` | Product pages with sticky booking panel (mobile: sticky button) |
| `/transportation` | Services, fleet (exterior/interior photos), routes, transfer & chauffeur booking form |
| `/airport-layover-tours` | 4h / 6h / 10h / custom packages with flight details and transit-time check |
| `/customised-tours`, `/about-us`, `/contact-us`, `/terms`, `/privacy`, `/cancellation-policy` | Content pages (text editable in the admin) |
| `/blog`, `/sitemap.xml`, `/robots.txt` | Blog, XML sitemap, robots |

### What the admin manages

Categories (unlimited subcategories, image + ALT, menu visibility, SEO, on/off), products (several categories per product, duplicate, featured order, private/shared, pricing method: per person · per vehicle/group · per ticket with entry / shared / private transfer options · by duration · on request, seasonal prices, extras, min/max guests, cut-off hours, confirmation method, itinerary stop types, dress code, FAQs, SEO, ALT text), availability (sold-out / few-left dates and times), fleet, transport services, transfer routes & prices, coupons, homepage banners, FAQs, pages, redirects from old URLs, blog, reviews, and site settings (contact details, social and review links, payment methods, homepage sections, GA4 and Search Console IDs).

## Run the backend (admin + API)

Requires PHP 8.2+, Composer and MySQL/MariaDB.

```bash
cd backend
composer install
cp .env.example .env            # set DB_*, APP_URL, FRONTEND_URL, ADMIN_EMAIL, ADMIN_PASSWORD
php artisan key:generate
php artisan migrate
php artisan db:seed             # admin user, settings and the catalogue from the client brief
php artisan storage:link
php artisan serve --port=8000   # admin: http://localhost:8000/admin
```

The website finds the API via `API_URL` (default `http://127.0.0.1:8000/api`). After changing seed data, refresh the offline snapshot with `node frontend/scripts/snapshot-api.mjs`.

## Run the website

Requires Node.js 22+.

```bash
cd frontend
npm install
npm run dev          # http://localhost:4321
npm run build        # production build (Hostinger Node.js hosting: npm start)
npm run build:pages  # static GitHub Pages preview (forms run in demo mode)
```

## Before launch

- Upload real photos (product galleries, fleet exterior/interior, category images) and fill in prices that are still "On request".
- Add the policy texts (terms, privacy, cancellation), trade licence number, GA4 measurement ID and Search Console verification in the admin.
- Add genuine reviews / guest photos if wanted (the Tripadvisor award and profile links show already).
- Set the `MAIL_*` settings in `backend/.env` (e.g. Hostinger SMTP for info@desertvoyagerstourism.com). Locally mail is only logged. The guest gets an automatic "request received" email, the team gets a copy (Site settings → Notifications), and the guest gets a "booking confirmed" email when a request is marked Booking Confirmed.
