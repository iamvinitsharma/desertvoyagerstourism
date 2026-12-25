<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Product;
use App\Models\TransportService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Client content file "DVT-WhatsApp tour.txt" (parsed by data/tools/parse-client-content.mjs into data/client-content.json).
 * Updates the existing listings in place (same slugs). Rules from the client's site-wide notes:
 * - only approved prices are published: "preview" / "brochure" prices still to be confirmed are hidden (kept in the admin);
 * - no blanket 24-hour free cancellation: the terms are confirmed per booking until the client approves a deadline;
 * - "Vinit only" notes go to the admin-only internal notes, never to the website;
 * - "keep unpublished" products are switched off.
 * Products 01 and 02 have final content in data/products/ and are not touched here.
 */
class ClientContentSeeder extends Seeder
{
    /** Client product code => existing slug */
    public const CODES = [
        '01' => 'abu-dhabi-half-day-small-group-tour', '02' => 'private-abu-dhabi-half-day-city-tour', '03' => 'private-abu-dhabi-full-day-city-tour',
        '04' => 'abu-dhabi-full-day-small-group-city-tour', '05' => 'abu-dhabi-golden-hour-sunset-tour', '06' => 'abu-dhabi-evening-city-tour',
        '07' => 'private-customisable-abu-dhabi-city-tour', '08' => 'private-sheikh-zayed-grand-mosque-tour', '09' => 'louvre-abu-dhabi-guided-tour',
        '10' => 'grand-mosque-baps-hindu-mandir-tour', '11' => 'private-baps-hindu-mandir-tour', '12' => 'abu-dhabi-falcon-hospital-tour',
        '13' => 'saadiyat-cultural-district-tour', '14' => 'private-dubai-city-tour-from-abu-dhabi', '15' => 'dubai-miracle-garden-global-village-tour',
        '16' => 'dubai-full-day-small-group-city-tour', '17' => 'al-ain-full-day-tour', '18' => 'fujairah-east-coast-tour',
        'S01' => 'abu-dhabi-evening-desert-safari', 'S02' => 'abu-dhabi-morning-desert-safari', 'S03' => 'abu-dhabi-sunrise-desert-safari',
        'S04' => 'private-abu-dhabi-desert-safari', 'S05' => 'private-romantic-desert-sunset-experience', 'S06' => 'overnight-desert-safari-abu-dhabi',
        'S07' => 'private-liwa-full-day-desert-experience', 'S08' => 'liwa-overnight-desert-safari', 'L01' => 'private-abu-dhabi-airport-layover-tour',
        'A01' => 'ferrari-world-abu-dhabi', 'A02' => 'warner-bros-world-abu-dhabi', 'A03' => 'seaworld-abu-dhabi', 'A04' => 'yas-waterworld',
        'A05' => 'yas-island-multi-park-pass', 'A06' => 'louvre-abu-dhabi-tickets', 'A07' => 'qasr-al-watan-tickets', 'A08' => 'teamlab-phenomena-abu-dhabi',
        'A09' => 'zayed-national-museum', 'A10' => 'natural-history-museum-abu-dhabi', 'A11' => 'national-aquarium-abu-dhabi', 'A12' => 'qasr-al-hosn',
        'A13' => 'guggenheim-abu-dhabi', 'A14' => 'burj-khalifa-at-the-top', 'A15' => 'museum-of-the-future', 'A16' => 'dubai-frame',
        'A17' => 'dubai-miracle-garden-tickets', 'A18' => 'global-village-tickets', 'A19' => 'the-view-at-the-palm',
        'A20' => 'dubai-aquarium-underwater-zoo', 'A21' => 'aquaventure-waterpark',
        'W01' => 'abu-dhabi-dhow-dinner-cruise', 'W02' => 'private-yacht-charter', 'W03' => 'mangrove-kayaking', 'W04' => 'speedboat-sightseeing-tour',
        'W05' => 'private-boat-tours', 'P01' => 'abu-dhabi-half-day-shore-excursion', 'P02' => 'abu-dhabi-full-day-shore-excursion',
        'P03' => 'private-shore-excursion-zayed-port', 'P04' => 'cruise-terminal-transfers',
    ];

    /** Transport codes => transport_services slug */
    private const SERVICES = [
        'T01' => 'airport-transfers', 'T02' => 'abu-dhabi-to-dubai-transfers', 'T03' => 'dubai-to-abu-dhabi-transfers',
        'T04' => 'intercity-transfers', 'T05' => 'chauffeur-services', 'T06' => 'luxury-vip-transportation',
        'T07' => 'mercedes-v-class-chauffeur', 'T08' => 'group-transportation-bus-rental', 'T09' => 'corporate-event-transportation',
        'P04' => 'cruise-terminal-transfers',
    ];

    private array $notes = [];

    public function run(): void
    {
        $items = json_decode(file_get_contents(__DIR__ . '/data/client-content.json'), true);
        // Team-only notes live outside git (public repo); import them where the file is available
        $notesFile = __DIR__ . '/data/client-notes.json';
        $this->notes = is_file($notesFile) ? json_decode(file_get_contents($notesFile), true) : [];

        foreach ($items as $it) {
            $code = $it['code'];
            if (isset(self::SERVICES[$code])) $this->service($it);
            if ($code === 'C01') $this->customPage($it);
            if (! isset(self::CODES[$code])) continue;

            $p = Product::where('slug', self::CODES[$code])->first();
            if (! $p) { $this->command?->warn("Missing product for {$code}"); continue; }
            $p->update($this->fields($it, $p));
        }
        $this->command?->info(count($items) . ' client content items applied');
    }

    private function fields(array $it, Product $p): array
    {
        $isTicket = $p->type === 'ticket';
        $quote = ($it['button'] ?? '') === 'Request a Quote' || in_array('Request a Quote', $it['facts'] ?? [], true) || isset($it['quoteDetails']);
        $info = [];
        $f = [
            'title' => $it['title'],
            'overview' => $it['overview'],
            'seo_title' => $it['seoTitle'] ?? null,
            'seo_description' => $it['seoDescription'] ?? Str::limit($it['overview'], 155),
            'booking_options' => $quote ? ['quote', 'whatsapp'] : ['request', 'whatsapp'],
            'confirmation_method' => $quote ? 'quote' : 'request',
            // Cancellation deadline not approved yet: terms are confirmed with each booking
            'free_cancellation_hours' => null,
        ];
        if (! empty($it['unpublished'])) $f['is_active'] = false;
        if (! empty($this->notes[$it['code']])) $f['internal_notes'] = $this->notes[$it['code']];

        // Facts line, e.g. "8½ hours • 9 am–5:30 pm • Shared"
        $other = [];
        foreach ($it['facts'] ?? [] as $x) {
            if (preg_match('/^(private|shared)\b/i', $x, $m)) $f['tour_style'] = strtolower($m[1]);
            elseif (preg_match('/\d\s*(am|pm)\b/i', $x)) $f['timing'] = trim(preg_replace('/^sample timing\s*/i', '', $x));
            elseif (preg_match('/\b(hours?|minutes?|minute|days?)\b/i', $x) && ! preg_match('/^up to/i', $x)) $f['duration'] = $x;
            elseif (! preg_match('/^(up to|request a quote|advance booking)/i', $x)) $other[] = $x;
        }
        if (empty($f['timing']) && $other) $f['timing'] = implode(' · ', $other);
        if (isset($f['tour_style'])) $f['group_type'] = Product::STYLES[$f['tour_style']];

        // Itinerary bullets: "Stop — what happens"; the route is also the highlights list
        if (! empty($it['itinerary'])) {
            $f['itinerary'] = array_map(fn ($s) => [
                'kinds' => $this->kinds($s['title'] . ' ' . $s['text']), 'time' => '', 'title' => $s['title'],
                'text' => Str::ucfirst($s['text']),
            ], $it['itinerary']);
            $f['highlights'] = array_map(fn ($s) => $s['title'], $it['itinerary']);
            $f['itinerary_note'] = null;
        }

        // What the package covers → inclusions, exclusions and notes
        if (! empty($it['covers'])) {
            $inc = []; $exc = [];
            foreach ($it['covers'] as $s) {
                if (preg_match('/\bexcluded\b/i', $s)) $exc[] = rtrim(preg_replace('/\s+(are|is)?\s*excluded\.?$/i', '', $s), '.');
                elseif (preg_match('/\b(confirm|check|depends?|var(y|ies)|requires?|governed|itemised|specifies|request)\b/i', $s)) $info[] = $s;
                else $inc[] = rtrim($s, '.');
            }
            $f['inclusions'] = $inc;
            $f['exclusions'] = $exc;
        }

        // Pickup & visitor information → pickup, dress code, guest notes
        if (! empty($it['pickup'])) {
            $dress = []; $pick = []; $time = [];
            foreach ($it['pickup'] as $s) {
                if (preg_match('/\b(wear|headscarf|shoulders|ankle|knees|modest)\b/i', $s)) $dress[] = $s;
                elseif (preg_match('/^(tell us|we check|timings and activities|access and the order)/i', $s)) $info[] = $s;
                elseif (preg_match('/\btime\b/i', $s)) $time[] = $s;
                else $pick[] = $s;
            }
            // Standard wording "Send your Abu Dhabi hotel name. We confirm pickup coverage and time on WhatsApp."
            if (preg_match('/send your abu dhabi hotel name/i', implode(' ', $pick))) {
                $pick = array_values(array_filter($pick, fn ($x) => ! preg_match('/send your abu dhabi hotel name/i', $x)));
                array_unshift($pick, 'Your Abu Dhabi hotel or residence: send us the name and we confirm pickup coverage.');
                $time = array_map(fn ($x) => preg_match('/we confirm pickup coverage and time on whatsapp/i', $x) ? 'Confirmed on WhatsApp before your tour.' : $x, $time);
            }
            $f['pickup_areas'] = implode(' ', $pick) ?: null;
            $f['pickup_time'] = implode(' ', $time) ?: null;
            $f['pickup_note'] = null;
            if ($dress) $f['dress_code'] = implode("\n", $dress);
            $f['hotel_pickup'] = (bool) preg_match('/hotel name|hotel return|private pickup/i', implode(' ', $it['pickup']) . ' ' . implode(' ', $it['covers'] ?? []));
        }

        // Tickets: no automatic e-ticket or infant promises (client note); transfers are an option on the same page
        if ($isTicket) {
            $f['inclusions'] = ['Entry ticket for your selected date and ticket type', 'Shared or private return transfer from Abu Dhabi, when selected'];
            $f['exclusions'] = ['Personal expenses and unlisted upgrades'];
        }

        // Tickets and quote-only products
        if (! empty($it['bookingOptions'])) $info = array_merge($info, preg_split('/(?<=\.)\s+/', $it['bookingOptions']));
        if (! empty($it['quoteDetails'])) $info[] = 'For your quote, please send: ' . lcfirst(preg_replace('/\s*Include your name.*$/', '', $it['quoteDetails']));
        $f['good_to_know'] = array_values(array_filter($info));

        $booking = $it['booking'] ?? ($it['quoteDetails'] ?? null ? 'We confirm availability, what is included, the total and cancellation terms before payment.'
            : 'We confirm the ticket type, total, delivery method and cancellation terms before payment.');
        $f['cancellation'] = [$booking];
        $f['faqs'] = array_values(array_merge($it['faqs'] ?? [], [['q' => 'How do I book?', 'a' => $booking]]));

        $f['related_products'] = array_values(array_filter(array_map(fn ($c) => self::CODES[$c] ?? null, $it['related'] ?? [])));

        // Unapproved preview / brochure prices are hidden (the figures stay in the admin for later)
        if (! $isTicket && (float) $p->price > 0 && in_array($p->pricing_method, ['per_person', 'per_group'], true)
            && ! empty($it['priceUnconfirmed'])) {
            $f['pricing_method'] = 'on_request';
        }
        return $f;
    }

    /** Stop type(s) from the client's wording */
    private function kinds(string $t): array
    {
        $k = [];
        if (preg_match('/\bpickup\b/i', $t)) $k[] = 'pickup';
        if (preg_match('/\bguided\b|with your guide|museum guide/i', $t)) $k[] = 'guided';
        if (preg_match('/\bphoto/i', $t)) $k[] = 'photo';
        if (preg_match('/drive past|from the vehicle/i', $t)) $k[] = 'drive';
        if (preg_match('/scenic drive|waterfront drive|dune drive|scenic/i', $t) && ! in_array('drive', $k, true)) $k[] = 'scenic';
        if (preg_match('/free time|independent|self-guided|at your own pace|lunch break|choose your own meal/i', $t)) $k[] = 'free';
        if (preg_match('/\breturn to\b|\bdrop-off\b/i', $t) && ! $k) $k[] = 'dropoff';
        return $k ?: ['visit'];
    }

    private function service(array $it): void
    {
        $s = TransportService::where('slug', self::SERVICES[$it['code']])->first();
        if (! $s) return;
        $s->update([
            'summary' => $it['overview'],
            'description' => ! empty($it['quoteDetails']) ? 'For your quote, please send: ' . lcfirst($it['quoteDetails']) : $s->description,
        ]);
    }

    private function customPage(array $it): void
    {
        Page::where('slug', 'customised-tours')->update(['heading' => 'Your Journey, Your Way', 'seo_description' => $it['seoDescription'] ?? $it['overview']]);
    }
}
