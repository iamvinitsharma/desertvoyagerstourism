<?php
// TOUR 01 – Abu Dhabi Half-Day Small Group Tour with Sheikh Zayed Grand Mosque (client content).
// Prices are entered before VAT; the website shows VAT-inclusive prices (AED 178.50 / 157.50).

$mosqueDress = "Women\n• Long, loose-fitting clothing covering arms and ankles\n• Headscarf covering the hair\n• No transparent or tight-fitting clothing\nMen\n• Long trousers covering the ankles\n• Modest shirts covering the shoulders\n• No shorts or sleeveless shirts\nGuests are requested to arrive appropriately dressed to ensure smooth entry into the mosque.";

return [
    'slug' => 'abu-dhabi-half-day-small-group-tour',
    'categories' => ['sightseeing-tours', 'abu-dhabi-city-tours'],
    'fields' => [
        'title' => 'Abu Dhabi Half-Day Small Group Tour with Sheikh Zayed Grand Mosque',
        'location' => 'Abu Dhabi',
        'duration' => 'Approx. 4.5 hours',
        'timing' => '8:30 AM – 1:00 PM',
        'tour_style' => 'small-group',
        'group_type' => 'Small group – shared (max 12 guests)',
        'languages' => 'English',
        'hotel_pickup' => true,

        'overview' => "Discover the highlights of Abu Dhabi in just half a day with an experienced local guide and a small group of fellow travellers.\n\n"
            . "Explore the magnificent Sheikh Zayed Grand Mosque, capture stunning reflections from Wahat Al Karama and admire the architectural beauty of Emirates Palace and Etihad Towers. Enjoy a scenic drive along the Corniche before discovering traditional Emirati life at Heritage Village and exploring the colourful Dates Market.\n\n"
            . "Along the way, learn how Abu Dhabi transformed from a small coastal settlement into the modern capital of the United Arab Emirates while preserving its rich cultural identity.\n\n"
            . "With a maximum of just 12 guests, comfortable air-conditioned transportation and convenient hotel pickup, this morning experience offers a more personal and relaxed way to explore Abu Dhabi while keeping your afternoon free.",
        'highlights' => [
            'Visit to Sheikh Zayed Grand Mosque',
            'Spectacular mosque views from Wahat Al Karama',
            'Emirates Palace photo stop',
            'Etihad Towers and the Abu Dhabi skyline',
            'Scenic drive along Abu Dhabi Corniche',
            'Traditional Emirati life at Heritage Village',
            'The authentic Abu Dhabi Dates Market',
            'Small-group experience limited to 12 guests',
        ],
        'itinerary' => [
            ['kinds' => ['pickup'], 'time' => '', 'title' => 'Hotel pickup', 'text' => 'Begin your morning with convenient pickup from your selected Abu Dhabi hotel. Meet your local guide and travel comfortably in an air-conditioned vehicle.'],
            ['kinds' => ['visit'], 'time' => '', 'title' => 'Sheikh Zayed Grand Mosque', 'text' => "Explore one of the world's most remarkable Islamic landmarks. Admire the magnificent white marble domes, intricate floral designs, spectacular chandeliers and impressive hand-knotted carpet while learning about Islamic architecture, Emirati traditions and the vision of the UAE's founding father, Sheikh Zayed."],
            ['kinds' => ['photo'], 'time' => '', 'title' => 'Wahat Al Karama', 'text' => "Visit this national memorial honouring the UAE's fallen heroes, one of Abu Dhabi's most beautiful viewpoints, with the Grand Mosque reflected across the memorial's pool."],
            ['kinds' => ['photo'], 'time' => '', 'title' => 'Emirates Palace Mandarin Oriental', 'text' => 'Capture the grandeur of this iconic luxury hotel, renowned for its Arabian architecture, elegant surroundings and beautifully landscaped gardens.'],
            ['kinds' => ['drive'], 'time' => '', 'title' => 'Etihad Towers', 'text' => "Admire the distinctive five-tower complex, one of the most recognisable features of Abu Dhabi's modern skyline."],
            ['kinds' => ['scenic'], 'time' => '', 'title' => 'Abu Dhabi Corniche', 'text' => "Enjoy panoramic views of the Arabian Gulf, landscaped gardens, waterfront promenades and the capital's impressive skyline."],
            ['kinds' => ['visit', 'free'], 'time' => '', 'title' => 'Heritage Village', 'text' => "Step back in time and discover traditional Emirati life before the discovery of oil. Explore traditional dwellings, Bedouin tents, local handicrafts and cultural exhibits, with beautiful views of Abu Dhabi's modern skyline across the water."],
            ['kinds' => ['visit', 'free'], 'time' => '', 'title' => 'Abu Dhabi Dates Market', 'text' => 'Explore a traditional market offering a wide variety of dates. Learn about their cultural significance in Emirati hospitality and enjoy the opportunity to buy local products.'],
            ['kinds' => ['dropoff'], 'time' => '', 'title' => 'Hotel drop-off', 'text' => 'Return comfortably to your hotel with the afternoon free to explore Abu Dhabi at your own pace.'],
        ],
        'itinerary_note' => 'The itinerary sequence may change depending on traffic, attraction opening hours and local conditions.',
        'inclusions' => [
            'Hotel pickup and drop-off from selected Abu Dhabi locations',
            'Comfortable air-conditioned transportation',
            'English-speaking licensed driver-guide or tour guide',
            'Sheikh Zayed Grand Mosque admission',
            'Heritage Village visit',
            'Bottled drinking water',
            'Sightseeing and photo stops as per itinerary',
        ],
        'exclusions' => [
            'Personal expenses and shopping',
            'Entry inside Emirates Palace and Etihad Towers',
            'Attractions outside the itinerary',
            'Gratuities (optional)',
        ],
        'pickup_areas' => 'Selected hotels in Abu Dhabi City, Yas Island and Saadiyat Island',
        'pickup_time' => 'Exact pickup time is sent on WhatsApp before the tour',
        'pickup_note' => "Pickup from Dubai, Al Ain, Abu Dhabi Airport and other emirates is not included.\nTransit passengers can book our dedicated Airport Layover Tour.",
        'dress_code' => $mosqueDress,
        'good_to_know' => [
            'Maximum group size of 12 guests.',
            'Tour duration includes pickup and drop-off.',
            'Comfortable walking shoes are recommended.',
            'Carry a valid passport or Emirates ID.',
            'Attraction access may change during Ramadan, religious occasions, public holidays and maintenance periods.',
            'Shopping is entirely optional.',
            'Solo travellers are welcome, subject to departure confirmation.',
            'Private tours are available separately for guests seeking greater flexibility.',
        ],
        'free_cancellation_hours' => 24,
        'cancellation' => [
            'Free cancellation up to 24 hours before departure.',
            'Cancellations within 24 hours and no-shows are non-refundable.',
            'If Desert Voyagers Tourism cancels the tour, you may choose an alternative date or a full refund.',
        ],
        'faqs' => [
            ['q' => 'How long is the Abu Dhabi half-day city tour?', 'a' => 'Approximately 4.5 hours, including hotel pickup and drop-off.'],
            ['q' => 'Is Sheikh Zayed Grand Mosque admission included?', 'a' => 'Yes, mosque admission is included in the tour price.'],
            ['q' => 'How many guests will be in the group?', 'a' => 'A maximum of 12 guests, for a more comfortable and personal sightseeing experience.'],
            ['q' => 'Can solo travellers join this tour?', 'a' => 'Yes. Solo travellers are welcome, subject to availability and the minimum departure requirement.'],
            ['q' => 'Do we enter Emirates Palace?', 'a' => 'The tour includes an exterior photo stop only.'],
            ['q' => 'Is hotel pickup included?', 'a' => 'Yes, from selected hotels in Abu Dhabi City, Yas Island and Saadiyat Island.'],
            ['q' => 'Is this tour suitable for families with children?', 'a' => 'Yes. The tour welcomes families, couples, solo travellers and small groups.'],
            ['q' => 'Can I book a private tour instead?', 'a' => 'Yes. Our Private Abu Dhabi Half-Day City Tour offers a dedicated vehicle and greater flexibility.'],
            ['q' => 'Can I visit Louvre Abu Dhabi and Qasr Al Watan?', 'a' => 'We recommend our Private Abu Dhabi Full-Day City Tour, which includes both attractions.'],
            ['q' => 'How do I confirm my booking?', 'a' => 'Submit your booking request online. Our team will confirm availability and share a secure payment link to complete your reservation.'],
        ],

        // Pricing & booking (before VAT; VAT 5% is added on the website)
        'pricing_method' => 'per_person',
        'price' => 170,
        'child_price' => 150,
        'infant_price' => 0,
        'vat_percent' => 5,
        'min_pax' => 1,
        'max_pax' => 12,
        'min_departure_pax' => 2,
        'confirmation_method' => 'request',
        'booking_options' => ['request', 'whatsapp'],
        'payment_link_on_request' => true,

        'related_products' => [
            'private-abu-dhabi-half-day-city-tour',
            'private-abu-dhabi-full-day-city-tour',
            'abu-dhabi-golden-hour-sunset-tour',
            'abu-dhabi-evening-desert-safari',
        ],
        'seo_title' => 'Abu Dhabi Half-Day City Tour & Grand Mosque | Small Group',
        'seo_description' => 'Explore Abu Dhabi in 4.5 hours with a small group of up to 12 guests. Visit Sheikh Zayed Grand Mosque, Heritage Village and the Corniche with hotel pickup.',
    ],
];
