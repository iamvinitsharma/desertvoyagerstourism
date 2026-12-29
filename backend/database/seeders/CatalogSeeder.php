<?php

namespace Database\Seeders;

use App\Models\Availability;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Models\TransferRoute;
use App\Models\TransportService;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The catalogue from the client brief (Dec 2026).
 * Prices: only those published on the current website are filled in; everything else is
 * "Price on request" until Desert Voyagers adds real prices in the admin.
 * Descriptions are short starters — the client will supply full content per category.
 */
class CatalogSeeder extends Seeder
{
    private array $cat = [];

    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['category_product', 'availabilities', 'price_rules', 'products', 'categories', 'vehicles', 'transport_services', 'transfer_routes', 'banners', 'faqs', 'pages', 'redirects'] as $t) DB::table($t)->truncate();
        Schema::enableForeignKeyConstraints();

        $this->categories();
        $this->products();
        $this->transport();
        $this->homepage();
        $this->pages();
        $this->settings();
        $this->relink();
        $this->call(PhotoSeeder::class);
        $this->call(ClientContentSeeder::class);
        $this->call(ProductContentSeeder::class);
        $this->call(TransferRateSeeder::class);
        $this->call(ReviewSeeder::class);
    }

    /** Blog posts and reels pointed at old product ids: link them to the new catalogue. */
    private function relink(): void
    {
        $id = fn ($slug) => Product::where('slug', $slug)->value('id');
        $map = [
            'desert' => ['abu-dhabi-evening-desert-safari', 'abu-dhabi-morning-desert-safari', 'overnight-desert-safari-abu-dhabi'],
            'mosque' => ['private-abu-dhabi-full-day-city-tour', 'abu-dhabi-half-day-small-group-tour', 'private-sheikh-zayed-grand-mosque-tour'],
            'default' => ['private-abu-dhabi-full-day-city-tour', 'abu-dhabi-evening-desert-safari', 'al-ain-full-day-tour'],
        ];
        foreach (\App\Models\Post::all() as $post) {
            $key = str_contains(strtolower($post->title . $post->category), 'safari') || str_contains(strtolower($post->title), 'desert') ? 'desert'
                : (str_contains(strtolower($post->title), 'mosque') ? 'mosque' : 'default');
            $post->update(['related_products' => array_values(array_filter(array_map($id, $map[$key])))]);
        }
        \App\Models\Reel::query()->delete(); // no placeholder guest videos (add genuine ones in the admin)
        \App\Models\Review::query()->delete();
    }

    private function m(?string $f): ?string { return $f ? "media/{$f}" : null; }

    // ------------------------------------------------------------------ categories
    private function categories(): void
    {
        $top = [
            // slug, name, icon, blurb, image, link, active
            ['sightseeing-tours', 'Sightseeing Tours', 'city-tours', 'Abu Dhabi, Dubai & Al Ain with local experts', 'pexels-tommy-milanese-7891838-scaled.webp', null, true],
            ['desert-safari', 'Desert Safari', 'desert-safari', 'Evening, sunrise, private & Liwa desert experiences', 'image-for-half-day-desert-safari.png', null, true],
            ['private-transfers', 'Private Transfers & Chauffeur Services', 'transport', 'Our own fleet, from sedans to luxury coaches', null, '/transportation', true],
            ['theme-parks-attraction-tickets', 'Theme Parks & Attraction Tickets', 'tickets', 'Yas Island, museums & Dubai icons, with transfers', 'louvre-museum-jpg.webp', '/tickets', true],
            ['airport-layover-tours', 'Airport Layover Tours', 'layover', 'See Abu Dhabi between flights at Zayed International', 'sheikh-zayed-grand-mosque-jpg.webp', '/airport-layover-tours', true],
            // Hidden until the client activates them (switch on in Categories)
            ['cruises-water-activities', 'Cruises & Water Activities', 'water', 'Dhow dinners, yachts & mangrove kayaking', null, null, false],
            ['cruise-shore-excursions', 'Cruise Shore Excursions', 'water', 'Shore excursions from Zayed Port (future activation)', null, null, false],
        ];
        $colors = ['sightseeing-tours' => '#2f64ae', 'desert-safari' => '#e8873a', 'private-transfers' => '#1f2a44', 'theme-parks-attraction-tickets' => '#3c9a4a', 'airport-layover-tours' => '#7a4fb3', 'cruises-water-activities' => '#0e9aa7', 'cruise-shore-excursions' => '#0e6f8a'];
        foreach ($top as $i => [$slug, $name, $icon, $blurb, $img, $link, $active]) {
            $this->cat[$slug] = Category::create(['color' => $colors[$slug] ?? null,
                'slug' => $slug, 'name' => $name, 'icon' => $icon, 'blurb' => $blurb, 'image' => $this->m($img),
                'image_alt' => $name . ' in Abu Dhabi', 'link_url' => $link, 'sort_order' => $i, 'is_active' => $active, 'show_in_menu' => $active,
            ])->id;
        }
        $subs = [
            ['abu-dhabi-city-tours', 'Abu Dhabi City Tours', 'sightseeing-tours'],
            ['cultural-heritage-museum-tours', 'Cultural, Heritage & Museum Tours', 'sightseeing-tours'],
            ['dubai-day-trips', 'Dubai Day Trips from Abu Dhabi', 'sightseeing-tours'],
            ['al-ain-other-emirates', 'Al Ain & Other Emirates', 'sightseeing-tours'],
            ['abu-dhabi-attractions', 'Abu Dhabi Attractions', 'theme-parks-attraction-tickets'],
            ['dubai-attractions', 'Dubai Attractions', 'theme-parks-attraction-tickets'],
            ['theme-parks', 'Theme Parks', 'theme-parks-attraction-tickets'],
        ];
        foreach ($subs as $i => [$slug, $name, $parent]) {
            $this->cat[$slug] = Category::create(['slug' => $slug, 'name' => $name, 'parent_id' => $this->cat[$parent], 'icon' => 'tickets', 'sort_order' => $i, 'is_active' => true])->id;
        }
    }

    // ------------------------------------------------------------------ shared content
    private const MOSQUE_DRESS = 'Sheikh Zayed Grand Mosque: modest, loose clothing covering arms and legs. Women must cover their hair. No shorts, sleeveless or see-through clothing.';
    private const BAPS_DRESS = 'BAPS Hindu Mandir: shoulders and knees covered; no tight or see-through clothing. Shoes are removed before entering.';

    private function tourDefaults(bool $private): array
    {
        return [
            'inclusions' => array_values(array_filter([
                'Hotel pickup & drop-off in Abu Dhabi', $private ? 'Private air-conditioned vehicle for your group' : 'Air-conditioned vehicle (shared)',
                'Licensed, English-speaking tourist guide', 'Bottled water',
            ])),
            'exclusions' => ['Meals unless stated', 'Entry tickets unless stated', 'Tips and personal expenses'],
            'good_to_know' => ['Carry your passport or Emirates ID.', 'Opening hours of attractions may change on public holidays and during Ramadan.', 'Pickup time is confirmed on WhatsApp the day before.'],
            'free_cancellation_hours' => 24,
            'cancellation' => ['Free cancellation up to 24 hours before the tour.', 'Cancellations within 24 hours and no-shows are non-refundable.'],
            'faqs' => [
                ['q' => 'Do I need to pay online?', 'a' => 'No. Send a booking request with no upfront payment and we confirm availability on WhatsApp. A secure payment link can be sent on request.'],
                ['q' => 'Is hotel pickup included?', 'a' => 'Yes, from hotels and residences in Abu Dhabi city. Pickup from other locations can be arranged on request.'],
            ],
            'group_type' => $private ? 'Private' : 'Small group',
            'languages' => 'English, Arabic',
            'pickup_areas' => 'Hotels and residences in Abu Dhabi city, Yas Island and Saadiyat',
            'pickup_time' => 'Confirmed on WhatsApp the day before',
        ];
    }

    private function safariDefaults(bool $private): array
    {
        return [
            'inclusions' => array_values(array_filter([
                'Hotel pickup & drop-off by 4x4', $private ? 'Private 4x4 for your group' : null, 'Dune drive with a licensed desert driver',
                'Sandboarding', 'Arabic coffee, tea & dates', 'Water & soft drinks',
            ])),
            'exclusions' => ['Quad biking (optional extra)', 'Alcoholic drinks', 'Tips and personal expenses'],
            'good_to_know' => ['Avoid heavy meals 1–2 hours before the dune drive.', 'Dune driving is not recommended for pregnant guests, guests with back problems or infants.', 'Wear comfortable clothes and closed shoes; bring sunglasses.'],
            'free_cancellation_hours' => 24,
            'cancellation' => ['Free cancellation up to 24 hours before the safari.', 'Cancellations within 24 hours and no-shows are non-refundable.', 'If the safari is cancelled due to weather, you can choose another date or a full refund.'],
            'faqs' => [
                ['q' => 'Is the safari suitable for children?', 'a' => 'Children aged 3+ can join. Tell us their ages in your request and we will advise the most comfortable option.'],
                ['q' => 'Can I add quad biking?', 'a' => 'Yes, quad biking can be added as an optional extra on selected safaris.'],
                ['q' => 'Do I need to pay online?', 'a' => 'No. Send a booking request with no upfront payment. We confirm availability on WhatsApp and share a secure payment link.'],
            ],
            'group_type' => $private ? 'Private' : 'Shared group',
            'languages' => 'English, Arabic',
            'pickup_areas' => 'Hotels and residences in Abu Dhabi city, Yas Island and Saadiyat',
            'pickup_time' => 'Confirmed on WhatsApp the day before',
            'hotel_pickup' => true,
        ];
    }

    private function ticketDefaults(): array
    {
        return [
            'inclusions' => ['Official entry ticket for the selected date', 'E-ticket by email and WhatsApp after confirmation', 'Return transfers when selected'],
            'exclusions' => ['Fast-track / express passes unless stated', 'Food and drinks'],
            'good_to_know' => ['Children under 3 usually enter free; carry ID for proof of age.', 'Opening hours vary by season; we confirm them with your booking.'],
            'cancellation' => ['Tickets are issued for the selected date and are non-refundable once issued.', 'If the attraction closes or cancels, you receive a full refund.'],
            'faqs' => [
                ['q' => 'When do I receive my ticket?', 'a' => 'Once we confirm your booking and payment, by email and WhatsApp.'],
                ['q' => 'Can I add transfers?', 'a' => 'Yes. Choose entry only, entry with shared transfers, or entry with private transfers from your hotel.'],
            ],
            'group_type' => 'Self-guided entry', 'languages' => 'English',
            'time_slots' => [],
            'ticket_options' => [
                ['key' => 'entry', 'label' => 'Entry tickets only', 'enabled' => true, 'adult' => null, 'child' => null, 'infant' => 0],
                ['key' => 'shared', 'label' => 'Entry tickets with shared transfers', 'enabled' => true, 'adult' => null, 'child' => null, 'infant' => 0],
                ['key' => 'private', 'label' => 'Entry tickets with private transfers', 'enabled' => true, 'adult' => null, 'child' => null, 'infant' => 0],
            ],
        ];
    }

    /** stops: [kind, title, text?] with kind guided|photo|drive|free → itinerary + highlights */
    private function stops(array $stops): array
    {
        return [
            'itinerary' => array_map(fn ($s) => ['kind' => $s[0], 'time' => $s[3] ?? '', 'title' => $s[1], 'text' => $s[2] ?? ''], $stops),
            'highlights' => array_values(array_slice(array_map(fn ($s) => $s[1], array_filter($stops, fn ($s) => $s[0] !== 'drive')), 0, 5)),
        ];
    }

    // ------------------------------------------------------------------ products
    private function products(): void
    {
        $ord = 0;
        $add = function (array $p, array $cats) use (&$ord) {
            $p['sort_order'] = $ord++;
            $p['category_id'] = $this->cat[$cats[0]];
            $p['is_active'] = $p['is_active'] ?? true;
            $p['cover_image_alt'] = $p['cover_image_alt'] ?? $p['title'];
            $prod = Product::create($p);
            $prod->categories()->sync(array_map(fn ($c) => $this->cat[$c], $cats));
            return $prod;
        };
        $privateTiers = [
            ['label' => 'Sedan · up to 3 guests', 'vehicle' => 'Standard Sedan', 'max_pax' => 3, 'price' => null],
            ['label' => 'Kia Carnival · up to 6 guests', 'vehicle' => 'Kia Carnival', 'max_pax' => 6, 'price' => null],
            ['label' => 'Mercedes-Benz V-Class · up to 6 guests', 'vehicle' => 'Mercedes-Benz V-Class', 'max_pax' => 6, 'price' => null],
            ['label' => 'Toyota Hiace · up to 12 guests', 'vehicle' => 'Toyota Hiace', 'max_pax' => 12, 'price' => null],
        ];
        $mosque = ['guided', 'Sheikh Zayed Grand Mosque', 'Guided visit inside the mosque courtyards and prayer halls.'];

        $tour = function (string $slug, string $title, array $cats, array $o) use ($add, $privateTiers) {
            $private = ($o['tour_style'] ?? 'small-group') === 'private';
            $base = array_merge($this->tourDefaults($private), [
                'type' => 'tour', 'booking_form' => 'standard', 'slug' => $slug, 'title' => $title, 'location' => 'Abu Dhabi',
                'hotel_pickup' => true, 'tour_style' => $private ? 'private' : 'small-group',
                'pricing_method' => $private ? 'per_group' : 'per_person', 'price' => 0, 'min_notice_days' => 1, 'cutoff_hours' => 24,
                'group_prices' => $private ? $privateTiers : null, 'min_pax' => 1, 'max_pax' => $private ? 12 : 30,
                'confirmation_method' => 'request', 'booking_options' => ['request', 'whatsapp'],
            ], $o);
            if (! empty($o['stops'])) { $base = array_merge($base, $this->stops($o['stops'])); }
            unset($base['stops']);
            if ($base['price'] == 0 && $base['pricing_method'] === 'per_person') $base['pricing_method'] = 'on_request';
            $base['overview'] = $base['overview'] ?? "{$title}. " . ($private ? 'A private experience for your group with a licensed local guide and hotel pickup in Abu Dhabi.' : 'Join a small group with a licensed local guide and hotel pickup in Abu Dhabi.');
            return $add($base, $cats);
        };

        // ---------------- A. Abu Dhabi City Tours
        $tour('abu-dhabi-half-day-small-group-tour', 'Abu Dhabi Half-Day Small Group Tour with Sheikh Zayed Grand Mosque', ['sightseeing-tours', 'abu-dhabi-city-tours'], [
            'tour_style' => 'small-group', 'price' => 150, 'duration' => '4.5 hours', 'timing' => '8:30 am – 1:00 pm',
            'cover_image' => $this->m('grand-mosque-1.png'), 'gallery' => [$this->m('grand-mosque-1.png'), $this->m('sheikh-zayed-grand-mosque-jpg.webp')],
            'dress_code' => self::MOSQUE_DRESS, 'is_featured' => true, 'featured_order' => 3,
            'stops' => [$mosque, ['photo', 'Emirates Palace & Etihad Towers'], ['drive', 'Abu Dhabi Corniche'], ['photo', 'Heritage Village'], ['free', 'Date market']],
        ]);
        $tour('private-abu-dhabi-half-day-city-tour', 'Private Abu Dhabi Half-Day City Tour with Sheikh Zayed Grand Mosque', ['sightseeing-tours', 'abu-dhabi-city-tours'], [
            'tour_style' => 'private', 'duration' => '4–5 hours', 'timing' => 'Flexible start time',
            'cover_image' => $this->m('sheikh-zayed-grand-mosque-jpg.webp'), 'gallery' => [$this->m('sheikh-zayed-grand-mosque-jpg.webp'), $this->m('grand-mosque-1.png')],
            'dress_code' => self::MOSQUE_DRESS, 'is_featured' => true, 'featured_order' => 11,
            'stops' => [$mosque, ['photo', 'Emirates Palace & Etihad Towers'], ['drive', 'Abu Dhabi Corniche'], ['photo', 'Heritage Village']],
        ]);
        $tour('private-abu-dhabi-full-day-city-tour', 'Private Abu Dhabi Full-Day City Tour with Grand Mosque, Qasr Al Watan & Louvre', ['sightseeing-tours', 'abu-dhabi-city-tours'], [
            'tour_style' => 'private', 'duration' => '8–9 hours', 'timing' => 'Flexible start time',
            'cover_image' => $this->m('qasr-al-watan.png'), 'gallery' => [$this->m('qasr-al-watan.png'), $this->m('grand-mosque-1.png'), $this->m('louvre-museum-jpg.webp')],
            'dress_code' => self::MOSQUE_DRESS, 'is_featured' => true, 'featured_order' => 1,
            'stops' => [$mosque, ['guided', 'Qasr Al Watan presidential palace', 'Entry ticket included.'], ['free', 'Louvre Abu Dhabi', 'Free time inside the museum. Entry ticket included.'], ['photo', 'Emirates Palace'], ['drive', 'Corniche & Saadiyat Island']],
        ]);
        $tour('abu-dhabi-full-day-small-group-city-tour', 'Abu Dhabi Full-Day City Tour with Grand Mosque & Qasr Al Watan – Small Group', ['sightseeing-tours', 'abu-dhabi-city-tours'], [
            'tour_style' => 'small-group', 'price' => 300, 'duration' => '8.5 hours', 'timing' => '9:00 am – 5:30 pm',
            'cover_image' => $this->m('qasr-al-watan.png'), 'gallery' => [$this->m('qasr-al-watan.png'), $this->m('grand-mosque-1.png')],
            'dress_code' => self::MOSQUE_DRESS,
            'stops' => [$mosque, ['guided', 'Qasr Al Watan presidential palace'], ['photo', 'Emirates Palace & Etihad Towers'], ['photo', 'Heritage Village'], ['drive', 'Abu Dhabi Corniche'], ['free', 'Date market']],
        ]);
        $tour('abu-dhabi-golden-hour-sunset-tour', 'Abu Dhabi Golden Hour – Qasr Al Watan & Grand Mosque Sunset Tour', ['sightseeing-tours', 'abu-dhabi-city-tours'], [
            'tour_style' => 'small-group', 'duration' => '5 hours', 'timing' => 'Afternoon to sunset',
            'cover_image' => $this->m('grand-mosque-1.png'), 'gallery' => [$this->m('grand-mosque-1.png'), $this->m('qasr-al-watan.png')],
            'dress_code' => self::MOSQUE_DRESS, 'is_featured' => true, 'featured_order' => 5,
            'stops' => [['guided', 'Qasr Al Watan in the afternoon light'], ['guided', 'Sheikh Zayed Grand Mosque at sunset'], ['photo', 'Grand Mosque illuminated after dark']],
        ]);
        $tour('abu-dhabi-evening-city-tour', 'Abu Dhabi Evening City Tour with Grand Mosque & Illuminated Skyline', ['sightseeing-tours', 'abu-dhabi-city-tours'], [
            'tour_style' => 'small-group', 'duration' => '4 hours', 'timing' => 'Evening',
            'cover_image' => $this->m('sheikh-zayed-grand-mosque-jpg.webp'), 'dress_code' => self::MOSQUE_DRESS,
            'stops' => [['guided', 'Sheikh Zayed Grand Mosque by night'], ['drive', 'Illuminated Corniche skyline'], ['photo', 'Marina Mall viewpoint'], ['photo', 'Emirates Palace lit up']],
        ]);
        $tour('private-customisable-abu-dhabi-city-tour', 'Private Customisable Abu Dhabi City Tour with Personal Guide', ['sightseeing-tours', 'abu-dhabi-city-tours'], [
            'tour_style' => 'private', 'pricing_method' => 'on_request', 'duration' => '4–10 hours', 'timing' => 'You choose',
            'cover_image' => $this->m('pexels-tommy-milanese-7891838-scaled.webp'),
            'overview' => 'Choose the places you want to see and the pace that suits you. Your personal licensed guide and private vehicle are yours for the day.',
            'highlights' => ['Choose your own stops', 'Personal licensed guide', 'Private vehicle', 'Flexible timing'],
        ]);

        // ---------------- B. Cultural, Heritage & Museum Tours
        $tour('private-sheikh-zayed-grand-mosque-tour', 'Private Sheikh Zayed Grand Mosque Guided Tour', ['sightseeing-tours', 'cultural-heritage-museum-tours'], [
            'tour_style' => 'private', 'duration' => '3 hours', 'timing' => 'Flexible start time',
            'cover_image' => $this->m('sheikh-zayed-grand-mosque-jpg.webp'), 'gallery' => [$this->m('sheikh-zayed-grand-mosque-jpg.webp'), $this->m('grand-mosque-1.png')],
            'dress_code' => self::MOSQUE_DRESS,
            'stops' => [['guided', 'Sheikh Zayed Grand Mosque courtyards'], ['guided', 'Main prayer hall & chandeliers'], ['free', 'Time for photos']],
        ]);
        $tour('louvre-abu-dhabi-guided-tour', 'Louvre Abu Dhabi Guided Tour with a Licensed Museum Guide', ['sightseeing-tours', 'cultural-heritage-museum-tours'], [
            'tour_style' => 'small-group', 'duration' => '3 hours', 'timing' => 'Daily, museum hours',
            'cover_image' => $this->m('louvre-museum-jpg.webp'), 'is_featured' => true, 'featured_order' => 9,
            'stops' => [['guided', 'Louvre Abu Dhabi galleries with a licensed museum guide'], ['free', 'Rain of light under the dome']],
        ]);
        $tour('grand-mosque-baps-hindu-mandir-tour', 'Private Sheikh Zayed Grand Mosque & BAPS Hindu Mandir Tour', ['sightseeing-tours', 'cultural-heritage-museum-tours'], [
            'tour_style' => 'private', 'duration' => '6 hours', 'timing' => 'Flexible start time',
            'cover_image' => $this->m('grand-mosque-1.png'), 'dress_code' => self::MOSQUE_DRESS . "\n" . self::BAPS_DRESS,
            'is_featured' => true, 'featured_order' => 7,
            'stops' => [$mosque, ['drive', 'Abu Dhabi to Abu Mureikhah'], ['guided', 'BAPS Hindu Mandir', 'Guided visit of the hand-carved stone temple.']],
        ]);
        $tour('private-baps-hindu-mandir-tour', 'Private BAPS Hindu Mandir Tour from Abu Dhabi', ['sightseeing-tours', 'cultural-heritage-museum-tours'], [
            'tour_style' => 'private', 'duration' => '4 hours', 'timing' => 'Flexible start time', 'dress_code' => self::BAPS_DRESS,
            'stops' => [['drive', 'Abu Dhabi to Abu Mureikhah'], ['guided', 'BAPS Hindu Mandir'], ['free', 'Time at the temple grounds']],
        ]);
        $tour('abu-dhabi-falcon-hospital-tour', 'Abu Dhabi Falcon Hospital Tour with Hotel Transfers', ['sightseeing-tours', 'cultural-heritage-museum-tours'], [
            'tour_style' => 'small-group', 'duration' => '3 hours', 'timing' => 'Morning',
            'stops' => [['guided', 'Abu Dhabi Falcon Hospital', 'Guided visit of the hospital and falcon museum.'], ['free', 'Hold a falcon (photo opportunity)']],
        ]);
        $tour('saadiyat-cultural-district-tour', 'Saadiyat Cultural District Tour – Louvre Abu Dhabi & Zayed National Museum', ['sightseeing-tours', 'cultural-heritage-museum-tours'], [
            'tour_style' => 'small-group', 'duration' => '5 hours', 'timing' => 'Daily',
            'cover_image' => $this->m('louvre-museum-jpg.webp'),
            'stops' => [['free', 'Louvre Abu Dhabi'], ['free', 'Zayed National Museum'], ['photo', 'Saadiyat Cultural District']],
        ]);

        // ---------------- C. Dubai Day Trips
        $tour('private-dubai-city-tour-from-abu-dhabi', 'Private Dubai City Tour from Abu Dhabi with Dubai Mall & Traditional Souks', ['sightseeing-tours', 'dubai-day-trips'], [
            'tour_style' => 'private', 'location' => 'Dubai', 'duration' => '9–10 hours', 'timing' => 'Flexible start time',
            'cover_image' => $this->m('dubai-mall-fountain-show-jpg.webp'), 'is_featured' => true, 'featured_order' => 4,
            'stops' => [['photo', 'Burj Al Arab & Jumeirah Beach'], ['drive', 'Palm Jumeirah'], ['free', 'Gold & Spice Souks'], ['guided', 'Al Fahidi historic district'], ['free', 'Dubai Mall & Burj Khalifa']],
        ]);
        $tour('dubai-miracle-garden-global-village-tour', 'Dubai Miracle Garden & Global Village Tour from Abu Dhabi', ['sightseeing-tours', 'dubai-day-trips'], [
            'tour_style' => 'small-group', 'location' => 'Dubai', 'duration' => '10 hours', 'timing' => 'Seasonal (winter)',
            'overview' => 'A seasonal day trip to Dubai Miracle Garden and Global Village from Abu Dhabi. Available in the winter season only.',
            'stops' => [['free', 'Dubai Miracle Garden'], ['free', 'Global Village']],
        ]);
        $tour('dubai-full-day-small-group-city-tour', 'Dubai Full-Day Small Group City Tour from Abu Dhabi', ['sightseeing-tours', 'dubai-day-trips'], [
            'tour_style' => 'small-group', 'price' => 450, 'location' => 'Dubai', 'duration' => '9 hours', 'timing' => '11:00 am – 8:00 pm',
            'cover_image' => $this->m('dubai-mall-fountain-show-jpg.webp'),
            'stops' => [['photo', 'Burj Al Arab'], ['drive', 'Palm Jumeirah'], ['free', 'Dubai Mall & Burj Khalifa'], ['photo', 'Dubai Fountain show']],
        ]);

        // ---------------- D. Al Ain & Other Emirates
        $tour('al-ain-full-day-tour', 'Al Ain Full-Day Tour from Abu Dhabi with Lunch & Jebel Hafeet', ['sightseeing-tours', 'al-ain-other-emirates'], [
            'tour_style' => 'small-group', 'price' => 330, 'location' => 'Al Ain', 'duration' => '10 hours', 'timing' => '8:30 am – 6:30 pm',
            'cover_image' => $this->m('al-ain-jahil-fort.png'), 'is_featured' => true, 'featured_order' => 8,
            'stops' => [['guided', 'Al Jahili Fort'], ['free', 'Al Ain Oasis (UNESCO site)'], ['guided', 'Al Ain Palace Museum'], ['free', 'Lunch'], ['drive', 'Jebel Hafeet mountain road'], ['photo', 'Jebel Hafeet summit views']],
        ]);
        $tour('fujairah-east-coast-tour', 'Fujairah & East Coast Tour from Abu Dhabi', ['sightseeing-tours', 'al-ain-other-emirates'], [
            'tour_style' => 'small-group', 'location' => 'Fujairah', 'duration' => '12 hours', 'timing' => 'Full day',
            'stops' => [['drive', 'Hajar Mountains'], ['photo', 'Friday Market (Masafi)'], ['guided', 'Al Bidya Mosque'], ['photo', 'Fujairah Fort'], ['free', 'Khor Fakkan beach']],
        ]);

        // ---------------- Desert Safari
        $safari = function (string $slug, string $title, array $o) use ($add, $privateTiers) {
            $private = ($o['tour_style'] ?? 'shared') === 'private';
            $p = array_merge($this->safariDefaults($private), [
                'type' => 'tour', 'booking_form' => 'standard', 'slug' => $slug, 'title' => $title, 'location' => 'Abu Dhabi',
                'tour_style' => $private ? 'private' : 'shared', 'pricing_method' => $private ? 'per_group' : 'per_person', 'price' => 0,
                'min_notice_days' => 1, 'cutoff_hours' => 24, 'max_pax' => $private ? 6 : 30, 'confirmation_method' => 'request', 'booking_options' => ['request', 'whatsapp'],
                'group_prices' => $private ? [['label' => 'Private 4x4 · up to 6 guests', 'vehicle' => '4x4 Land Cruiser', 'max_pax' => 6, 'price' => null]] : null,
                'addons' => $private ? null : [['key' => 'quad', 'label' => 'Quad bike (30 min)', 'sub' => 'Optional extra, per rider', 'price' => 150, 'per' => 'person']],
            ], $o);
            if (! empty($o['stops'])) { $p = array_merge($p, $this->stops($o['stops'])); }
            unset($p['stops']);
            if ($p['price'] == 0 && $p['pricing_method'] === 'per_person') $p['pricing_method'] = 'on_request';
            $p['overview'] = $p['overview'] ?? "{$title}. " . ($private ? 'Your own 4x4 and desert driver, at your pace.' : 'A shared desert experience with hotel pickup by 4x4.');
            return $add($p, ['desert-safari']);
        };
        $safari('abu-dhabi-evening-desert-safari', 'Abu Dhabi Evening Desert Safari with BBQ Dinner & Live Shows', [
            'price' => 170, 'duration' => '6 hours', 'timing' => '3:00 pm – 9:00 pm', 'is_featured' => true, 'featured_order' => 2,
            'cover_image' => $this->m('image-for-half-day-desert-safari.png'), 'gallery' => [$this->m('image-for-half-day-desert-safari.png'), $this->m('image-for-morning-desert-safari.png'), $this->m('image-for-overnight-desert-safari1-jpg.webp')],
            'stops' => [['drive', 'Dune bashing in a 4x4', '', '4:15 pm'], ['photo', 'Sunset photo stop', '', '5:15 pm'], ['free', 'Sandboarding & camel ride', '', '5:30 pm'], ['free', 'Camp: henna, Arabic coffee, costumes', '', '6:00 pm'], ['guided', 'BBQ dinner & live shows', 'Tanura, belly dance and fire shows.', '7:00 pm']],
        ]);
        $safari('abu-dhabi-morning-desert-safari', 'Abu Dhabi Morning Desert Safari with Dune Bashing & Camel Ride', [
            'price' => 260, 'duration' => '3–4 hours', 'timing' => '8:00 am – 11:30 am', 'cover_image' => $this->m('image-for-morning-desert-safari.png'),
            'stops' => [['drive', 'Dune bashing in a 4x4'], ['free', 'Camel ride'], ['free', 'Sandboarding'], ['photo', 'Red dune photo stop']],
        ]);
        $safari('abu-dhabi-sunrise-desert-safari', 'Abu Dhabi Sunrise Desert Safari with Traditional Bedouin Coffee', [
            'duration' => '4 hours', 'timing' => 'Early morning', 'cover_image' => $this->m('image-for-sunrise-safari1.png'),
            'stops' => [['photo', 'Sunrise over the dunes'], ['free', 'Traditional Bedouin coffee'], ['drive', 'Dune drive'], ['free', 'Camel ride']],
        ]);
        $safari('private-abu-dhabi-desert-safari', 'Private Abu Dhabi Desert Safari', [
            'tour_style' => 'private', 'duration' => '4–6 hours', 'timing' => 'Morning or evening', 'cover_image' => $this->m('image-for-half-day-desert-safari.png'),
            'stops' => [['drive', 'Private dune drive'], ['photo', 'Sunset or sunrise photo stop'], ['free', 'Sandboarding & camel ride'], ['free', 'Optional dinner at camp']],
        ]);
        $safari('private-romantic-desert-sunset-experience', 'Private Romantic Desert Sunset Experience', [
            'tour_style' => 'private', 'duration' => '4 hours', 'timing' => 'Afternoon to sunset', 'cover_image' => $this->m('image-for-overnight-desert-safari1-jpg.webp'),
            'stops' => [['drive', 'Private 4x4 into the dunes'], ['free', 'Private sunset setup for two'], ['photo', 'Sunset photos']],
        ]);
        $safari('overnight-desert-safari-abu-dhabi', 'Overnight Desert Safari in Abu Dhabi', [
            'price' => 450, 'duration' => 'Overnight', 'timing' => '3:30 pm – 10:00 am (next day)', 'cover_image' => $this->m('image-for-overnight-desert-safari1-jpg.webp'),
            'stops' => [['drive', 'Dune drive'], ['photo', 'Desert sunset'], ['free', 'Dinner & live shows'], ['free', 'Overnight at a Bedouin-style camp'], ['photo', 'Sunrise'], ['free', 'Breakfast']],
        ]);
        $safari('private-liwa-full-day-desert-experience', 'Private Liwa Full-Day Desert Experience', [
            'tour_style' => 'private', 'location' => 'Liwa', 'duration' => '12 hours', 'timing' => 'Full day',
            'cover_image' => $this->m('image-for-morning-desert-safari.png'), 'is_featured' => true, 'featured_order' => 12,
            'stops' => [['drive', 'Abu Dhabi to Liwa Oasis'], ['photo', 'Moreeb Dune (Tal Moreeb)'], ['free', 'Lunch in Liwa'], ['guided', 'Liwa forts & date farms']],
        ]);
        $safari('liwa-overnight-desert-safari', 'Liwa Overnight Desert Safari', [
            'location' => 'Liwa', 'duration' => 'Overnight', 'timing' => 'Two days',
            'stops' => [['drive', 'Abu Dhabi to the Empty Quarter'], ['photo', 'Sunset over Liwa dunes'], ['free', 'Dinner & overnight camp'], ['photo', 'Sunrise']],
        ]);

        // ---------------- Airport Layover (duration-based)
        $add(array_merge($this->tourDefaults(true), [
            'type' => 'tour', 'booking_form' => 'layover', 'slug' => 'private-abu-dhabi-airport-layover-tour', 'title' => 'Private Abu Dhabi Airport Layover Tour',
            'location' => 'Zayed International Airport (AUH)', 'tour_style' => 'private', 'pricing_method' => 'duration', 'price' => 0,
            'duration' => '4, 6 or 10 hours', 'timing' => 'Based on your flight times', 'hotel_pickup' => false,
            'cover_image' => $this->m('sheikh-zayed-grand-mosque-jpg.webp'), 'is_featured' => true, 'featured_order' => 6,
            'overview' => "Make the most of a long layover at Zayed International Airport. Our driver-guide meets you at arrivals, shows you Abu Dhabi's highlights and brings you back in good time for your next flight.",
            'package_options' => [
                ['key' => '4h', 'label' => '4 Hours – Grand Mosque & City Highlights', 'hours' => 4, 'price' => null, 'enabled' => true],
                ['key' => '6h', 'label' => '6 Hours – Grand Mosque & Qasr Al Watan', 'hours' => 6, 'price' => null, 'enabled' => true],
                ['key' => '10h', 'label' => '10 Hours – Grand Mosque, Qasr Al Watan & Louvre', 'hours' => 10, 'price' => null, 'enabled' => true],
                ['key' => 'custom', 'label' => 'Customised Layover Tour – based on your transit time', 'hours' => null, 'price' => null, 'enabled' => true],
            ],
            'pickup_areas' => 'Meet & greet at Zayed International Airport (AUH) arrivals', 'pickup_time' => 'Matched to your arrival flight',
            'dress_code' => self::MOSQUE_DRESS, 'min_notice_days' => 1, 'cutoff_hours' => 24, 'max_pax' => 12,
            'group_prices' => null,
        ], $this->stops([['guided', 'Sheikh Zayed Grand Mosque'], ['guided', 'Qasr Al Watan (6 & 10 hours)'], ['free', 'Louvre Abu Dhabi (10 hours)'], ['photo', 'Corniche & Emirates Palace'], ['drive', 'Back to the airport']])), ['airport-layover-tours']);

        // ---------------- Tickets
        $ticket = function (string $slug, string $title, string $location, array $cats, ?string $img = null, array $o = []) use ($add) {
            return $add(array_merge($this->ticketDefaults(), [
                'type' => 'ticket', 'booking_form' => 'ticket', 'slug' => $slug, 'title' => $title, 'location' => $location,
                'tour_style' => 'self-guided', 'pricing_method' => 'on_request', 'price' => 0, 'duration' => 'Flexible',
                'cover_image' => $this->m($img), 'min_notice_days' => 0, 'cutoff_hours' => 12, 'confirmation_method' => 'request', 'booking_options' => ['request', 'whatsapp'],
                'overview' => "{$title}. Choose entry tickets only or add shared or private transfers from your hotel.",
                'highlights' => ['Entry tickets for your chosen date', 'Optional shared or private transfers', 'Tickets on WhatsApp & email'],
            ], $o), $cats);
        };
        $ad = ['theme-parks-attraction-tickets', 'abu-dhabi-attractions'];
        $adPark = ['theme-parks-attraction-tickets', 'abu-dhabi-attractions', 'theme-parks'];
        $ticket('ferrari-world-abu-dhabi', 'Ferrari World Abu Dhabi', 'Yas Island', $adPark, null, ['is_featured' => true, 'featured_order' => 10]);
        $ticket('warner-bros-world-abu-dhabi', 'Warner Bros. World Abu Dhabi', 'Yas Island', $adPark);
        $ticket('seaworld-abu-dhabi', 'SeaWorld Abu Dhabi', 'Yas Island', $adPark);
        $ticket('yas-waterworld', 'Yas Waterworld', 'Yas Island', $adPark);
        $ticket('yas-island-multi-park-pass', 'Yas Island Multi-Park Passes', 'Yas Island', $adPark);
        $ticket('louvre-abu-dhabi-tickets', 'Louvre Abu Dhabi', 'Saadiyat Island', $ad, 'louvre-museum-jpg.webp');
        $ticket('qasr-al-watan-tickets', 'Qasr Al Watan', 'Abu Dhabi', $ad, 'qasr-al-watan.png');
        $ticket('teamlab-phenomena-abu-dhabi', 'teamLab Phenomena Abu Dhabi', 'Saadiyat Island', $ad);
        $ticket('zayed-national-museum', 'Zayed National Museum', 'Saadiyat Island', $ad);
        $ticket('natural-history-museum-abu-dhabi', 'Natural History Museum Abu Dhabi', 'Saadiyat Island', $ad);
        $ticket('national-aquarium-abu-dhabi', 'The National Aquarium Abu Dhabi', 'Abu Dhabi', $ad);
        $ticket('qasr-al-hosn', 'Qasr Al Hosn', 'Abu Dhabi', $ad);
        $ticket('guggenheim-abu-dhabi', 'Guggenheim Abu Dhabi', 'Saadiyat Island', $ad);
        $du = ['theme-parks-attraction-tickets', 'dubai-attractions'];
        $ticket('burj-khalifa-at-the-top', 'Burj Khalifa At The Top', 'Dubai', $du, 'dubai-mall-fountain-show-jpg.webp', ['time_slots' => ['10:00', '12:00', '14:00', '16:00', '17:30', '19:00', '20:30', '22:00']]);
        $ticket('museum-of-the-future', 'Museum of the Future', 'Dubai', $du);
        $ticket('dubai-frame', 'Dubai Frame', 'Dubai', $du);
        $ticket('dubai-miracle-garden-tickets', 'Dubai Miracle Garden', 'Dubai', $du);
        $ticket('global-village-tickets', 'Global Village', 'Dubai', $du);
        $ticket('the-view-at-the-palm', 'The View at The Palm', 'Dubai', $du);
        $ticket('dubai-aquarium-underwater-zoo', 'Dubai Aquarium & Underwater Zoo', 'Dubai', $du);
        $ticket('aquaventure-waterpark', 'Aquaventure Waterpark', 'Dubai', ['theme-parks-attraction-tickets', 'dubai-attractions', 'theme-parks']);

        // ---------------- Cruises & Water (unpublished until availability is confirmed)
        foreach ([
            ['abu-dhabi-dhow-dinner-cruise', 'Abu Dhabi Dhow Dinner Cruise', 'shared'],
            ['private-yacht-charter', 'Private Yacht Charter', 'private'],
            ['mangrove-kayaking', 'Mangrove Kayaking', 'small-group'],
            ['speedboat-sightseeing-tour', 'Speedboat Sightseeing Tour', 'small-group'],
            ['private-boat-tours', 'Private Boat Tours', 'private'],
        ] as [$slug, $title, $style]) {
            $add(array_merge($this->tourDefaults($style === 'private'), [
                'type' => 'tour', 'booking_form' => 'standard', 'slug' => $slug, 'title' => $title, 'location' => 'Abu Dhabi', 'tour_style' => $style,
                'pricing_method' => 'on_request', 'price' => 0, 'duration' => 'To be confirmed', 'is_active' => false,
                'overview' => "{$title} in Abu Dhabi. Details and prices will be published once availability is confirmed.",
                'highlights' => [], 'min_notice_days' => 1,
            ]), ['cruises-water-activities']);
        }

        // ---------------- Cruise Shore Excursions (category hidden; reusable templates)
        foreach ([
            ['abu-dhabi-half-day-shore-excursion', 'Abu Dhabi Half-Day Shore Excursion', 'small-group', '4–5 hours'],
            ['abu-dhabi-full-day-shore-excursion', 'Abu Dhabi Full-Day Shore Excursion', 'small-group', '8 hours'],
            ['private-shore-excursion-zayed-port', 'Private Shore Excursion from Zayed Port', 'private', 'Matched to your ship'],
            ['cruise-terminal-transfers', 'Cruise Terminal Transfers', 'private', 'One way'],
        ] as [$slug, $title, $style, $duration]) {
            $add(array_merge($this->tourDefaults($style === 'private'), [
                'type' => 'tour', 'booking_form' => 'standard', 'slug' => $slug, 'title' => $title, 'location' => 'Zayed Port, Abu Dhabi', 'tour_style' => $style,
                'pricing_method' => 'on_request', 'price' => 0, 'duration' => $duration, 'is_active' => false,
                'overview' => "{$title}. Pickup at Zayed Port cruise terminal, back on board in good time.",
                'pickup_areas' => 'Zayed Port cruise terminal', 'min_notice_days' => 2, 'highlights' => [],
            ]), ['cruise-shore-excursions']);
        }
    }

    // ------------------------------------------------------------------ transportation
    private function transport(): void
    {
        $services = [
            ['airport-transfers', 'Airport Transfers', 'Meet & greet at Zayed International (AUH) and Dubai (DXB) with flight tracking.', 'layover', 'route', true],
            ['abu-dhabi-to-dubai-transfers', 'Abu Dhabi to Dubai Private Transfers', 'Door-to-door private transfers from Abu Dhabi to anywhere in Dubai.', 'transport', 'route', true],
            ['dubai-to-abu-dhabi-transfers', 'Dubai to Abu Dhabi Private Transfers', 'Comfortable private transfers from Dubai hotels and airports to Abu Dhabi.', 'transport', 'route', true],
            ['intercity-transfers', 'Intercity Transfers Across the UAE', 'Al Ain, Sharjah, Ras Al Khaimah, Fujairah and more.', 'transport', 'route', true],
            ['chauffeur-services', 'Half-Day & Full-Day Chauffeur Services', 'A private car and driver at your disposal, hourly, half-day or full-day.', 'clock', 'hourly', true],
            ['luxury-vip-transportation', 'Luxury & VIP Transportation', 'Executive sedans, luxury SUVs and VIP vans for special guests.', 'award', 'quote', true],
            ['mercedes-v-class-chauffeur', 'Mercedes-Benz V-Class Chauffeur Services', 'Spacious, premium V-Class vans with professional chauffeurs.', 'transport', 'hourly', true],
            ['group-transportation-bus-rental', 'Group Transportation & Bus Rental', 'Hiace, Coaster, 35-seater and 50-seater luxury coaches for groups.', 'users', 'quote', true],
            ['corporate-event-transportation', 'Corporate & Event Transportation', 'Conferences, weddings, roadshows and events with dedicated coordination.', 'landmark', 'quote', true],
            ['cruise-terminal-transfers', 'Cruise Terminal Transfers', 'Transfers to and from Zayed Port cruise terminal (future activation).', 'water', 'route', false],
        ];
        foreach ($services as $i => [$slug, $title, $summary, $icon, $pricing, $active]) {
            TransportService::create(compact('slug', 'title', 'summary', 'icon', 'pricing') + ['is_active' => $active, 'sort_order' => $i]);
        }

        $all = ['airport-transfers', 'abu-dhabi-to-dubai-transfers', 'dubai-to-abu-dhabi-transfers', 'intercity-transfers', 'chauffeur-services'];
        $vehicles = [
            ['standard-sedan', 'Standard Sedan', 'Sedan', 3, 2, ['Air conditioning', 'Professional driver'], $all],
            ['executive-sedan-lexus', 'Executive Sedan – Lexus', 'Executive sedan', 3, 2, ['Leather seats', 'Bottled water', 'Professional chauffeur'], array_merge($all, ['luxury-vip-transportation', 'corporate-event-transportation'])],
            ['kia-carnival', 'Kia Carnival', 'MPV', 7, 4, ['Spacious seating', 'Ideal for families'], $all],
            ['mercedes-v-class', 'Mercedes-Benz V-Class', 'Luxury van', 6, 6, ['Captain seats', 'Leather interior', 'Wi-Fi on request'], array_merge($all, ['mercedes-v-class-chauffeur', 'luxury-vip-transportation'])],
            ['mercedes-v-class-falcon-edition', 'Mercedes-Benz V-Class Falcon Edition', 'VIP van', 6, 6, ['VIP lounge interior', 'Premium finishes'], ['mercedes-v-class-chauffeur', 'luxury-vip-transportation', 'corporate-event-transportation']],
            ['luxury-suv', 'Luxury SUVs', 'SUV', 6, 4, ['Premium comfort', 'Professional chauffeur'], array_merge($all, ['luxury-vip-transportation'])],
            ['toyota-hiace', 'Toyota Hiace', 'Van', 12, 10, ['Ideal for small groups'], array_merge($all, ['group-transportation-bus-rental'])],
            ['toyota-coaster', 'Toyota Coaster', 'Minibus', 22, 15, ['Group travel', 'Air conditioning'], ['group-transportation-bus-rental', 'corporate-event-transportation', 'intercity-transfers']],
            ['luxury-bus-30-35-seater', '30–35 Seater Luxury Buses', 'Bus', 35, 30, ['Reclining seats', 'Luggage compartment'], ['group-transportation-bus-rental', 'corporate-event-transportation']],
            ['luxury-coach-50-seater', '50-Seater Luxury Coaches', 'Coach', 50, 45, ['Reclining seats', 'Large luggage hold'], ['group-transportation-bus-rental', 'corporate-event-transportation']],
        ];
        foreach ($vehicles as $i => [$slug, $name, $class, $seats, $luggage, $features, $svc]) {
            Vehicle::create([
                'slug' => $slug, 'name' => $name, 'vehicle_class' => $class, 'seats' => $seats, 'luggage' => $luggage,
                'description' => "{$name} from the Desert Voyagers fleet, with a professional driver.", 'features' => $features,
                'services' => array_values(array_unique($svc)), 'exterior_images' => [], 'interior_images' => [], 'is_active' => true, 'sort_order' => $i,
            ]);
        }

        foreach ([
            ['Zayed International Airport (AUH)', 'Abu Dhabi City', 'about 30 min'],
            ['Abu Dhabi City', 'Zayed International Airport (AUH)', 'about 30 min'],
            ['Abu Dhabi', 'Dubai', 'about 1h 30m'],
            ['Dubai', 'Abu Dhabi', 'about 1h 30m'],
            ['Dubai International Airport (DXB)', 'Abu Dhabi', 'about 1h 45m'],
            ['Abu Dhabi', 'Al Ain', 'about 1h 45m'],
            ['Abu Dhabi', 'Yas Island', 'about 25 min'],
        ] as $i => [$from, $to, $duration]) {
            TransferRoute::create(['from_location' => $from, 'to_location' => $to, 'duration' => $duration, 'prices' => [], 'is_active' => true, 'sort_order' => $i]);
        }
    }

    // ------------------------------------------------------------------ homepage
    private function homepage(): void
    {
        $banners = [
            ['Abu Dhabi sightseeing', 'Discover Abu Dhabi with Local Experts', 'Private sightseeing tours, unforgettable desert experiences, cultural discoveries and premium transportation across the UAE.', 'pexels-tommy-milanese-7891838-scaled.webp', 'Visitor at Sheikh Zayed Grand Mosque, Abu Dhabi'],
            ['Cultural landmarks', 'Qasr Al Watan & the Grand Mosque', 'Guided visits with licensed tourist guides, privately or in small groups.', 'qasr-al-watan.png', 'Qasr Al Watan presidential palace, Abu Dhabi'],
            ['Louvre Abu Dhabi', 'Art, history & architecture on Saadiyat', 'Museum tours with licensed guides and entry tickets with transfers.', 'louvre-museum-jpg.webp', 'Louvre Abu Dhabi on Saadiyat Island'],
            ['Desert experiences', 'Evening, sunrise & private desert safaris', 'Selected desert experiences with hotel pickup by 4x4.', 'image-for-half-day-desert-safari.png', '4x4 dune drive in the Abu Dhabi desert'],
        ];
        foreach ($banners as $i => [$eyebrow, $title, $subtitle, $img, $alt]) {
            Banner::create([
                'eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle, 'image' => $this->m($img), 'image_alt' => $alt,
                'button1_label' => 'Explore Tours', 'button1_url' => '/tours', 'button2_label' => 'Plan Your Private Trip', 'button2_url' => '/customised-tours',
                'is_active' => true, 'sort_order' => $i,
            ]);
        }

        $faqs = [
            ['home', 'Do I need to pay online to book?', 'No upfront payment is required to enquire. Send a booking request and our team confirms availability on WhatsApp or email, then shares a secure payment link. Your reservation is secured once the required payment is received.'],
            ['home', 'Is hotel pickup included?', 'Most sightseeing tours and desert safaris include pickup from hotels and residences in Abu Dhabi. Each tour page shows the pickup details.'],
            ['home', 'What is the difference between private and small-group tours?', 'Private tours are only for your group, with a fixed price per vehicle or group and flexible timing. Small-group tours are shared with other guests and priced per person.'],
            ['home', 'What should I wear to the Sheikh Zayed Grand Mosque?', 'Modest, loose clothing covering arms and legs. Women must cover their hair with a headscarf. No shorts, sleeveless, tight or see-through clothing. Please arrive appropriately dressed.'],
            ['home', 'Can you plan a customised itinerary?', 'Yes. Tell us your interests, dates and budget on the Customised Tours page and our local experts will plan it for you.'],
            ['home', 'Do you operate your own vehicles?', 'Yes. We operate our own fleet, from sedans and Mercedes-Benz V-Class vans to 50-seater luxury coaches.'],
            ['transportation', 'How do I book a transfer?', 'Choose your route and vehicle, add your flight details if it is an airport transfer, and send the request. We confirm the price and pickup on WhatsApp.'],
            ['transportation', 'What if my route has no listed price?', 'Send a Request a Quote form with your pickup and drop-off and we reply with a price.'],
            ['transportation', 'Do you track flights?', 'Yes, for airport transfers we track your flight and adjust the pickup if it is early or delayed.'],
            ['layover', 'Can I leave the airport during my layover?', 'It depends on your nationality and visa requirements. Please check your eligibility before booking; we confirm the tour only after you confirm you can exit the airport.'],
            ['layover', 'How much transit time do I need?', 'We recommend at least 6 hours between flights for the 4-hour tour, so there is time for immigration and check-in.'],
            ['layover', 'What about my luggage?', 'Tell us your luggage in the booking form. Hand luggage can stay in the vehicle; checked luggage is normally transferred by the airline.'],
            ['custom', 'How does a customised tour work?', 'Share your interests, dates, group size and budget. We send a proposed itinerary and price, and adjust it until it is right for you.'],
        ];
        foreach ($faqs as $i => [$page, $q, $a]) Faq::create(['page' => $page, 'question' => $q, 'answer' => $a, 'is_active' => true, 'sort_order' => $i]);
    }

    private function pages(): void
    {
        $about = '<p>Desert Voyagers Tourism LLC is an Abu Dhabi-based tour operator and destination management company. Our local experts and licensed tourist guides run private and small-group sightseeing tours, selected desert experiences, attraction tickets and premium transportation with our own fleet of vehicles.</p><p>We focus on Abu Dhabi sightseeing and cultural experiences, from the Sheikh Zayed Grand Mosque and Qasr Al Watan to the Louvre Abu Dhabi and the desert, and we plan personalised itineraries across the UAE.</p>';
        $draft = '<p><em>Policy text to be provided by Desert Voyagers Tourism.</em></p>';
        foreach ([
            ['about-us', 'About Us', 'Abu Dhabi-based local experts', $about],
            ['contact-us', 'Contact Us', 'We are here to help', '<p>Send us a message, call or WhatsApp us. We reply quickly, 7 days a week.</p>'],
            ['customised-tours', 'Customised Tours', 'Your Journey, Your Way', '<p>Let our local experts create a personalised UAE experience based on your interests, schedule and budget.</p>'],
            ['terms', 'Terms & Conditions', null, $draft],
            ['privacy', 'Privacy Policy', null, file_get_contents(__DIR__ . '/data/pages/privacy.html')],
            ['cancellation-policy', 'Cancellation & Refund Policy', null, $draft],
        ] as [$slug, $title, $heading, $body]) Page::create(compact('slug', 'title', 'heading', 'body') + ['is_active' => true]);

        // Old website URLs → new pages (add more in the admin under Redirects)
        foreach ([
            ['/sightseeing-tours', '/category/sightseeing-tours'], ['/safari-tours', '/category/desert-safari'],
            ['/tour/half-day-desert-safari', '/tours/abu-dhabi-evening-desert-safari'], ['/services', '/transportation'],
            ['/abu-dhabi-tour-package', '/customised-tours'], ['/about', '/about-us'], ['/contact', '/contact-us'],
            ['/category/city-tours', '/category/sightseeing-tours'], ['/category/tickets', '/tickets'], ['/category/adventure', '/category/desert-safari'],
        ] as [$from, $to]) Redirect::create(['from_path' => $from, 'to_path' => $to, 'status_code' => 301, 'is_active' => true]);
    }

    private function settings(): void
    {
        SiteSetting::current()->update([
            'company_name' => 'Desert Voyagers Tourism LLC',
            'phone' => '+971 55 948 3631', 'phone_2' => '+971 50 642 4626', 'whatsapp' => '971559483631',
            'email' => 'info@desertvoyagerstourism.com', 'hours' => 'Daily 10:00 am – 10:00 pm',
            'address' => 'Office 1012, 1st Floor, Office Lab – Al Jazira Club, Al Nahyan Zone 1, Abu Dhabi, UAE',
            'po_box' => 'P.O. Box 26921, Abu Dhabi, UAE',
            'payment_methods' => 'Cash · Credit/debit card (secure payment link on request) · Bank transfer',
            'homepage_sections' => array_fill_keys(array_keys(SiteSetting::SECTIONS), true),
            'rating_average' => null, 'rating_total' => null,
            'notification_email' => 'Info@desertvoyagerstourism.com',
            'tripadvisor_url' => 'https://www.tripadvisor.com/Attraction_Review-g294013-d26176225-Reviews-Desert_Voyagers_Tourism_LLC-Abu_Dhabi_Emirate_of_Abu_Dhabi.html',
            'award_name' => "Travellers' Choice", 'award_year' => 2026, 'award_note' => 'Top 10% worldwide',
            'award_badge' => 'media/travellers-choice-2026-badge.webp',
            'award_url' => 'https://www.tripadvisor.com/Attraction_Review-g294013-d26176225-Reviews-Desert_Voyagers_Tourism_LLC-Abu_Dhabi_Emirate_of_Abu_Dhabi.html',
            'google_reviews_url' => 'https://maps.app.goo.gl/daafP8WZv3fRaCrt6',
            'facebook' => 'https://www.facebook.com/desertvoyagerstourism/',
            'instagram' => 'https://www.instagram.com/desertvoyagerstourism/',
        ]);
    }
}
