<?php
// TOUR 02 – Private Abu Dhabi Half-Day City Tour with Sheikh Zayed Grand Mosque (client content).
// Fixed price per private group, entered before VAT: AED 700 + 5% VAT = AED 735 for 1–4 guests.
// Larger groups and vehicle upgrades are quoted on request.

$mosqueDress = "Women\n• Long, loose-fitting clothing covering arms and ankles\n• Headscarf covering the hair\n• No transparent or tight-fitting clothing\nMen\n• Long trousers covering the ankles\n• Modest shirts covering the shoulders\n• No shorts or sleeveless shirts\nGuests are requested to arrive appropriately dressed to ensure smooth entry into the mosque.";

return [
    'slug' => 'private-abu-dhabi-half-day-city-tour',
    'categories' => ['sightseeing-tours', 'abu-dhabi-city-tours'],
    'fields' => [
        'title' => 'Private Abu Dhabi Half-Day City Tour with Sheikh Zayed Grand Mosque',
        'location' => 'Abu Dhabi',
        'duration' => 'Approx. 4 hours',
        'timing' => '9:00 AM – 1:00 PM (other times on request)',
        'tour_style' => 'private',
        'group_type' => 'Private – exclusive to your group',
        'languages' => 'English',
        'hotel_pickup' => true,

        'overview' => "Explore Abu Dhabi at your own pace with a private vehicle and a dedicated local guide, exclusively for you and your family or friends.\n\n"
            . "Discover the architectural splendour of Sheikh Zayed Grand Mosque, enjoy spectacular views from Wahat Al Karama and admire the capital's iconic landmarks, including Emirates Palace, Etihad Towers and the Corniche.\n\n"
            . "Step back in time at Heritage Village to experience traditional Emirati life, then explore the local Dates Market. Throughout the journey, your guide shares stories about Abu Dhabi's history, royal heritage, culture and remarkable transformation into a modern global capital.\n\n"
            . "With personal attention, flexible sightseeing stops and comfortable private transportation, this experience is ideal for couples, families and travellers who value privacy, convenience and a deeper understanding of Abu Dhabi.",
        'highlights' => [
            'Private vehicle exclusively for your group',
            'Personal experience with a licensed local guide',
            'Guided visit to Sheikh Zayed Grand Mosque',
            'Panoramic mosque views from Wahat Al Karama',
            'Emirates Palace and Etihad Towers',
            'Scenic drive along Abu Dhabi Corniche',
            'Traditional Emirati culture at Heritage Village',
            'Abu Dhabi Dates Market',
            'Flexible sightseeing pace within the tour duration',
            'Door-to-door hotel transfers',
        ],
        'itinerary' => [
            ['kinds' => ['pickup'], 'time' => '', 'title' => 'Private hotel pickup', 'text' => 'Your private sightseeing experience begins with pickup from your hotel or residence. Meet your local guide and travel in the comfort of a private air-conditioned vehicle.'],
            ['kinds' => ['guided'], 'time' => '', 'title' => 'Sheikh Zayed Grand Mosque', 'text' => "Discover the vision behind one of the world's most remarkable mosques. Admire its white marble architecture, intricate floral designs, magnificent chandeliers, reflective pools and impressive hand-knotted carpet, and learn about Islamic art, Emirati culture and the legacy of Sheikh Zayed, the founding father of the UAE."],
            ['kinds' => ['photo'], 'time' => '', 'title' => 'Wahat Al Karama', 'text' => "Visit this national memorial dedicated to the UAE's fallen heroes and capture panoramic photographs of Sheikh Zayed Grand Mosque across the memorial's reflecting pool."],
            ['kinds' => ['drive'], 'time' => '', 'title' => 'Emirates Palace Mandarin Oriental', 'text' => 'Admire the exterior of this prestigious luxury hotel, celebrated for its Arabian architecture, landscaped gardens and distinctive golden domes.'],
            ['kinds' => ['drive'], 'time' => '', 'title' => 'Etihad Towers', 'text' => "See the striking contemporary architecture of Abu Dhabi's iconic five-tower complex, a prominent feature of the capital's skyline."],
            ['kinds' => ['scenic'], 'time' => '', 'title' => 'Abu Dhabi Corniche', 'text' => 'Enjoy a relaxing drive along the waterfront, with landscaped gardens, beaches, modern skyscrapers and views of the Arabian Gulf.'],
            ['kinds' => ['visit', 'free'], 'time' => '', 'title' => 'Heritage Village', 'text' => "Discover Abu Dhabi's cultural roots through traditional Bedouin dwellings, local handicrafts and historical exhibits, with waterfront views of the modern city skyline."],
            ['kinds' => ['visit', 'free'], 'time' => '', 'title' => 'Abu Dhabi Dates Market', 'text' => 'Explore the traditional Dates Market, discover different varieties of dates and learn about their importance in Emirati hospitality, with free time to buy local specialities and souvenirs.'],
            ['kinds' => ['dropoff'], 'time' => '', 'title' => 'Private hotel drop-off', 'text' => 'End your experience with a comfortable private transfer back to your hotel or residence.'],
        ],
        'itinerary_note' => 'The itinerary can be adjusted to your interests within the booked duration, depending on traffic and attraction opening hours.',
        'inclusions' => [
            'Private hotel pickup and drop-off',
            'Private air-conditioned vehicle exclusively for your group',
            'English-speaking licensed driver-guide or tour guide',
            'Sheikh Zayed Grand Mosque admission',
            'Heritage Village visit',
            'Bottled drinking water',
            'Sightseeing and photo stops as per itinerary',
            'Personalised sightseeing experience',
        ],
        'exclusions' => [
            'Meals and additional refreshments',
            'Personal expenses and shopping',
            'Entry inside Emirates Palace and Etihad Towers',
            'Additional attractions outside the itinerary',
            'Additional hours beyond the booked duration',
            'Gratuities (optional)',
        ],
        'pickup_areas' => 'Selected hotels and residences in Abu Dhabi City, Yas Island and Saadiyat Island',
        'pickup_time' => 'Exact pickup time is confirmed on WhatsApp before the tour',
        'pickup_note' => "Other pickup locations can be arranged on request and may involve additional charges.\nAirport passengers are recommended to book our Abu Dhabi Airport Layover Tour.",
        'dress_code' => $mosqueDress,
        'good_to_know' => [
            'This is a private tour exclusively for your group; no other travellers join your vehicle.',
            'Tour duration includes pickup and drop-off.',
            'Alternative departure times are subject to availability.',
            'Comfortable walking shoes are recommended.',
            'Carry a valid passport or Emirates ID.',
            'Attraction access may change during Ramadan, religious occasions and public holidays.',
            'Shopping is entirely optional.',
            'Itinerary adjustments are possible within the booked duration.',
            'Luxury vehicle upgrades are available on request at an additional charge.',
            'Larger groups can request a customised quotation.',
        ],
        'free_cancellation_hours' => 24,
        'cancellation' => [
            'Free cancellation up to 24 hours before departure.',
            'Cancellations within 24 hours and no-shows are non-refundable.',
            'If Desert Voyagers Tourism cancels the tour, you may choose an alternative date or a full refund.',
        ],
        'faqs' => [
            ['q' => 'Is this a completely private tour?', 'a' => 'Yes. The vehicle and guide are reserved exclusively for you and your group.'],
            ['q' => 'Is the price per person or per group?', 'a' => 'The standard price is per private group of up to four guests. Larger groups and luxury vehicle upgrades are available on request.'],
            ['q' => 'Can we choose our own pickup time?', 'a' => 'Yes. Alternative pickup times can be arranged, subject to availability and attraction opening hours.'],
            ['q' => 'Can we customise the itinerary?', 'a' => 'Yes. The itinerary can be adjusted to your interests within the booked tour duration.'],
            ['q' => 'Is Sheikh Zayed Grand Mosque admission included?', 'a' => 'Yes, mosque admission is included in the tour price.'],
            ['q' => 'Can we upgrade to a luxury vehicle?', 'a' => 'Yes. Premium vehicles, including the Mercedes-Benz V-Class, are available on request at an additional charge.'],
            ['q' => 'Is this tour suitable for families and senior travellers?', 'a' => 'Yes. Private transportation and a flexible pace make this experience particularly suitable for families, couples and senior travellers.'],
            ['q' => 'Can we include Louvre Abu Dhabi or Qasr Al Watan?', 'a' => 'For these attractions we recommend our Private Abu Dhabi Full-Day City Tour.'],
            ['q' => 'Can we extend the tour duration?', 'a' => 'Additional hours may be arranged, subject to availability and additional charges.'],
            ['q' => 'How do I confirm my booking?', 'a' => 'Submit your booking request online. Our team will confirm availability and share a secure payment link to complete your reservation.'],
        ],

        // Pricing & booking: fixed price per private group, before VAT (website shows AED 735 incl. VAT)
        'pricing_method' => 'per_group',
        'price' => 700,
        'vat_percent' => 5,
        'group_prices' => [
            ['label' => 'Standard private tour · 1–4 guests', 'vehicle' => 'Private car', 'max_pax' => 4, 'price' => 700],
            ['label' => '5–6 guests', 'vehicle' => 'Private van', 'max_pax' => 6, 'price' => null],
            ['label' => '7–12 guests', 'vehicle' => 'Private minibus', 'max_pax' => 12, 'price' => null],
            ['label' => 'Larger group (13+ guests)', 'vehicle' => 'Coach', 'max_pax' => 50, 'price' => null],
        ],
        'addons' => [
            ['key' => 'v-class', 'label' => 'Mercedes-Benz V-Class upgrade', 'sub' => 'Premium vehicle upgrade', 'price' => 0, 'per' => 'group'],
            ['key' => 'v-class-falcon', 'label' => 'Mercedes-Benz V-Class Falcon Edition upgrade', 'sub' => 'Premium vehicle upgrade', 'price' => 0, 'per' => 'group'],
        ],
        'child_price' => null,
        'infant_price' => 0,
        'min_pax' => 1,
        'max_pax' => 50,
        'min_departure_pax' => null,
        'confirmation_method' => 'request',
        'booking_options' => ['request', 'quote', 'whatsapp'],
        'payment_link_on_request' => true,

        'related_products' => [
            'abu-dhabi-half-day-small-group-tour',
            'private-abu-dhabi-full-day-city-tour',
            'abu-dhabi-golden-hour-sunset-tour',
            'grand-mosque-baps-hindu-mandir-tour',
            'private-dubai-city-tour-from-abu-dhabi',
        ],
        'seo_title' => 'Private Abu Dhabi Half-Day City Tour with Grand Mosque',
        'seo_description' => 'Discover Abu Dhabi on a private 4-hour city tour with a local guide, Grand Mosque visit, Heritage Village, Corniche and private hotel transfers.',
    ],
];
