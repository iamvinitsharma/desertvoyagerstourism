<?php
// TOUR 03 – Private Abu Dhabi Full-Day City Tour with Grand Mosque, Qasr Al Watan & Louvre (client points, Dec 2026).
// Fixed price per private group, entered before VAT: AED 1,400 + 5% VAT = AED 1,470 for 1–4 guests.
// All three admissions included. No Monday departures (Louvre Abu Dhabi is closed on Mondays).

$mosqueDress = "Women\n• Long, loose-fitting clothing covering arms and ankles\n• Headscarf covering the hair\n• No transparent or tight-fitting clothing\nMen\n• Long trousers covering the ankles\n• Modest shirts covering the shoulders\n• No shorts or sleeveless shirts\nGuests are requested to arrive appropriately dressed to ensure smooth entry into the mosque.";

return [
    'slug' => 'private-abu-dhabi-full-day-city-tour',
    'categories' => ['sightseeing-tours', 'abu-dhabi-city-tours'],
    'fields' => [
        'title' => 'Private Abu Dhabi Full-Day City Tour with Grand Mosque, Qasr Al Watan & Louvre',
        'location' => 'Abu Dhabi',
        'duration' => 'Approx. 8.5 hours',
        'timing' => 'Morning pickup, time confirmed on WhatsApp',
        'tour_style' => 'private',
        'group_type' => 'Private – exclusive to your group',
        'languages' => 'English',
        'hotel_pickup' => true,

        'overview' => "Spend a full day discovering Abu Dhabi's three great landmarks with a private vehicle and your own local guide.\n\n"
            . "Begin at Sheikh Zayed Grand Mosque, then capture its reflection from Wahat Al Karama. Explore the halls and exhibitions of Qasr Al Watan, the working presidential palace, at your own pace before a relaxed lunch break at Marina Mall.\n\n"
            . "In the afternoon, cross to Saadiyat Island for free time inside Louvre Abu Dhabi, where art from every continent sits beneath the museum's famous dome.\n\n"
            . "All three admission tickets are included, so you can simply enjoy the day while your guide takes care of the route and timings.",
        'highlights' => [
            'Private vehicle and licensed guide for your group',
            'Guided visit to Sheikh Zayed Grand Mosque',
            'Mosque reflections from Wahat Al Karama',
            'Free time inside Qasr Al Watan',
            'Lunch break at Marina Mall',
            'Free time inside Louvre Abu Dhabi',
            'All three admission tickets included',
            'Door-to-door hotel transfers',
        ],
        'itinerary' => [
            ['kinds' => ['pickup'], 'time' => '', 'title' => 'Private hotel pickup', 'text' => 'Meet your guide at your Abu Dhabi hotel or residence and set off in your private air-conditioned vehicle.'],
            ['kinds' => ['guided'], 'time' => '', 'title' => 'Sheikh Zayed Grand Mosque', 'text' => 'Discover the white marble domes, floral inlays, chandeliers and hand-knotted carpet with your guide, and learn about Islamic architecture and the vision of Sheikh Zayed.'],
            ['kinds' => ['photo'], 'time' => '', 'title' => 'Wahat Al Karama', 'text' => "Photograph the Grand Mosque reflected across the pool of this memorial to the UAE's fallen heroes."],
            ['kinds' => ['visit', 'free'], 'time' => '', 'title' => 'Qasr Al Watan', 'text' => 'Free time inside the presidential palace: the Great Hall, the House of Knowledge and exhibitions on the UAE’s governance and heritage. Admission included.'],
            ['kinds' => ['free'], 'time' => '', 'title' => 'Marina Mall – lunch break', 'text' => 'Choose your own lunch from the restaurants and cafés at Marina Mall (meal at your own expense).'],
            ['kinds' => ['visit', 'free'], 'time' => '', 'title' => 'Louvre Abu Dhabi', 'text' => 'Free time inside the museum on Saadiyat Island to explore the galleries and the “rain of light” beneath the dome. Admission included.'],
            ['kinds' => ['dropoff'], 'time' => '', 'title' => 'Private hotel drop-off', 'text' => 'Return to your hotel or residence in your private vehicle.'],
        ],
        'itinerary_note' => 'The order of visits can be adjusted to opening hours, traffic and your interests within the booked duration. Louvre Abu Dhabi is closed on Mondays, so this tour does not run on Mondays.',
        'inclusions' => [
            'Private hotel pickup and drop-off',
            'Private air-conditioned vehicle exclusively for your group',
            'English-speaking licensed driver-guide or tour guide',
            'Sheikh Zayed Grand Mosque admission',
            'Qasr Al Watan admission',
            'Louvre Abu Dhabi admission',
            'Bottled drinking water',
        ],
        'exclusions' => [
            'Lunch and refreshments',
            'Personal expenses and shopping',
            'Additional attractions outside the itinerary',
            'Additional hours beyond the booked duration',
            'Gratuities (optional)',
        ],
        'pickup_areas' => 'Selected hotels and residences in Abu Dhabi City, Yas Island and Saadiyat Island',
        'pickup_time' => 'Exact pickup time is confirmed on WhatsApp before the tour',
        'pickup_note' => "Other pickup locations can be arranged on request and may involve additional charges.\nAirport passengers are recommended to book our Abu Dhabi Airport Layover Tour.",
        'dress_code' => $mosqueDress,
        'good_to_know' => [
            'This is a private tour exclusively for your group.',
            'Not available on Mondays (Louvre Abu Dhabi is closed).',
            'Tour duration includes pickup and drop-off.',
            'Comfortable walking shoes are recommended.',
            'Carry a valid passport or Emirates ID.',
            'Attraction access may change during Ramadan, religious occasions, public holidays and official events.',
            'Luxury vehicle upgrades and larger groups are available on request.',
        ],
        'free_cancellation_hours' => 24,
        'cancellation' => [
            'Free cancellation up to 24 hours before departure.',
            'Cancellations within 24 hours and no-shows are non-refundable.',
            'If Desert Voyagers Tourism cancels the tour, you may choose an alternative date or a full refund.',
        ],
        'faqs' => [
            ['q' => 'Are the admission tickets included?', 'a' => 'Yes. Sheikh Zayed Grand Mosque, Qasr Al Watan and Louvre Abu Dhabi admissions are all included in the price.'],
            ['q' => 'Is the price per person or per group?', 'a' => 'AED 1,470 including VAT covers a private group of up to four guests. Larger groups and vehicle upgrades are quoted on request.'],
            ['q' => 'Why can I not book on a Monday?', 'a' => 'Louvre Abu Dhabi is closed on Mondays, so this tour runs Tuesday to Sunday.'],
            ['q' => 'Is lunch included?', 'a' => 'No. We stop at Marina Mall, where you can choose from many restaurants and cafés at your own expense.'],
            ['q' => 'Do we have a guide inside Qasr Al Watan and the Louvre?', 'a' => 'You have free time to explore both at your own pace. A licensed museum guide can be arranged on request.'],
            ['q' => 'How do I confirm my booking?', 'a' => 'Submit your booking request online. Our team will confirm availability and share a secure payment link to complete your reservation.'],
        ],

        // Fixed price per private group, before VAT (website shows AED 1,470 incl. VAT)
        'pricing_method' => 'per_group',
        'price' => 1400,
        'vat_percent' => 5,
        'group_prices' => [
            ['label' => 'Standard private tour · 1–4 guests', 'vehicle' => 'Private car', 'max_pax' => 4, 'price' => 1400],
            ['label' => '5–6 guests', 'vehicle' => 'Private van', 'max_pax' => 6, 'price' => null],
            ['label' => '7–12 guests', 'vehicle' => 'Private minibus', 'max_pax' => 12, 'price' => null],
            ['label' => 'Larger group (13+ guests)', 'vehicle' => 'Coach', 'max_pax' => 50, 'price' => null],
        ],
        'addons' => [
            ['key' => 'v-class', 'label' => 'Mercedes-Benz V-Class upgrade', 'sub' => 'Premium vehicle upgrade', 'price' => 0, 'per' => 'group'],
        ],
        'child_price' => null,
        'infant_price' => 0,
        'min_pax' => 1,
        'max_pax' => 50,
        'closed_weekdays' => [1],
        'confirmation_method' => 'request',
        'booking_options' => ['request', 'quote', 'whatsapp'],
        'payment_link_on_request' => true,

        'related_products' => [
            'private-abu-dhabi-half-day-city-tour',
            'abu-dhabi-full-day-small-group-city-tour',
            'saadiyat-cultural-district-tour',
            'abu-dhabi-golden-hour-sunset-tour',
        ],
        'seo_title' => 'Private Abu Dhabi Full-Day Tour: Grand Mosque, Qasr Al Watan & Louvre',
        'seo_description' => 'Private 8.5-hour Abu Dhabi tour with Grand Mosque, Wahat Al Karama, Qasr Al Watan and Louvre Abu Dhabi. All admissions included, hotel pickup, AED 1,470 for up to 4.',
    ],
];
