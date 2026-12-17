<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Structure for the client brief: subcategories, products in several categories,
 * pricing methods, ticket transfer options, seasonal pricing, coupons, fleet,
 * transfer routes, banners, FAQs, pages, redirects and homepage section toggles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('categories')->nullOnDelete();
            $table->string('image')->nullable()->after('color');
            $table->string('image_alt')->nullable()->after('image');
            $table->text('description')->nullable()->after('blurb');
            $table->boolean('show_in_menu')->default(true)->after('is_active');
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
        });

        // One product can appear in several categories without duplicate pages
        Schema::create('category_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unique(['category_id', 'product_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('booking_form', 20)->default('standard')->after('type');      // standard | ticket | layover
            $table->string('tour_style', 20)->nullable()->after('booking_form');          // private | shared | small-group | self-guided
            $table->string('pricing_method', 20)->default('per_person')->after('tour_style'); // per_person | per_group | per_ticket | duration | on_request
            $table->json('group_prices')->nullable()->after('addons');      // [{label, vehicle, max_pax, price}]
            $table->json('package_options')->nullable()->after('group_prices'); // layover durations: [{label, hours, price, enabled}]
            $table->json('ticket_options')->nullable()->after('package_options'); // [{key, label, enabled, adult, child, infant}]
            $table->unsignedSmallInteger('min_pax')->default(1)->after('daily_capacity');
            $table->unsignedSmallInteger('max_pax')->nullable()->after('min_pax');
            $table->unsignedSmallInteger('cutoff_hours')->default(24)->after('max_pax');
            $table->string('confirmation_method', 30)->default('request')->after('cutoff_hours'); // request | reserve_pay_later | whatsapp
            $table->boolean('payment_link_on_request')->default(true)->after('confirmation_method');
            $table->text('dress_code')->nullable()->after('good_to_know');
            $table->string('cover_image_alt')->nullable()->after('cover_image');
            $table->json('gallery_alt')->nullable()->after('gallery');
            $table->unsignedInteger('featured_order')->default(0)->after('is_featured');
        });

        Schema::create('price_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');                                  // e.g. "Summer season", "New Year's Eve"
            $table->date('starts_on');
            $table->date('ends_on');
            $table->enum('adjustment', ['fixed', 'percent'])->default('fixed'); // fixed = new adult/from price; percent = +/- %
            $table->decimal('value', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('description')->nullable();
            $table->enum('type', ['percent', 'fixed'])->default('percent');
            $table->decimal('value', 10, 2);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->decimal('min_total', 10, 2)->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->json('product_ids')->nullable();                 // null = all products
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('vehicle_class')->nullable();             // Sedan, Executive, MPV, Van, SUV, Minibus, Bus, Coach
            $table->unsignedSmallInteger('seats')->nullable();
            $table->unsignedSmallInteger('luggage')->nullable();
            $table->text('description')->nullable();
            $table->json('exterior_images')->nullable();
            $table->json('interior_images')->nullable();
            $table->json('features')->nullable();                    // ["Wi-Fi", "Leather seats", ...]
            $table->json('services')->nullable();                    // transport service slugs this vehicle is used for
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->decimal('half_day_rate', 10, 2)->nullable();
            $table->decimal('full_day_rate', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
        });

        Schema::create('transport_services', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('icon')->default('car');
            $table->string('image')->nullable();
            $table->string('pricing', 20)->default('route');         // route | hourly | quote
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('transfer_routes', function (Blueprint $table) {
            $table->id();
            $table->string('from_location');
            $table->string('to_location');
            $table->string('duration')->nullable();                  // "about 1h 30m"
            $table->json('prices')->nullable();                      // [{vehicle_id, one_way, round_trip}]
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('eyebrow')->nullable();
            $table->string('title');
            $table->text('subtitle')->nullable();
            $table->string('image');
            $table->string('image_alt')->nullable();
            $table->string('button1_label')->nullable();
            $table->string('button1_url')->nullable();
            $table->string('button2_label')->nullable();
            $table->string('button2_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->string('page')->default('home');                 // home | transportation | layover | custom | general
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();                        // about-us, contact-us, terms, privacy, cancellation-policy…
            $table->string('title');
            $table->string('heading')->nullable();
            $table->longText('body')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();                   // /tour/full-day-abu-dhabi-city-tour/
            $table->string('to_path');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->json('homepage_sections')->nullable();           // {hero:true, categories:true, ...}
            $table->string('ga4_id')->nullable();
            $table->string('gsc_verification')->nullable();
            $table->string('tripadvisor_url')->nullable();
            $table->string('google_reviews_url')->nullable();
            $table->string('payment_methods')->nullable();           // "Cash · Card via payment link · Bank transfer"
            $table->string('trade_licence')->nullable();
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('source_url')->nullable()->after('source');
            $table->string('photo')->nullable()->after('source_url');
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('kind', 20)->default('product')->after('ref'); // product | transfer | layover | custom | contact
            $table->json('details')->nullable()->after('notes');           // flight info, luggage, route, vehicle, option…
            $table->string('coupon_code')->nullable()->after('estimated_total');
            $table->decimal('discount', 10, 2)->default(0)->after('coupon_code');
            $table->string('tour_title')->nullable()->change();
            $table->date('date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn(['kind', 'details', 'coupon_code', 'discount']));
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn(['source_url', 'photo']));
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn(['homepage_sections', 'ga4_id', 'gsc_verification', 'tripadvisor_url', 'google_reviews_url', 'payment_methods', 'trade_licence']));
        foreach (['redirects', 'pages', 'faqs', 'banners', 'transfer_routes', 'transport_services', 'vehicles', 'coupons', 'price_rules', 'category_product'] as $t) Schema::dropIfExists($t);
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['booking_form', 'tour_style', 'pricing_method', 'group_prices', 'package_options', 'ticket_options', 'min_pax', 'max_pax', 'cutoff_hours', 'confirmation_method', 'payment_link_on_request', 'dress_code', 'cover_image_alt', 'gallery_alt', 'featured_order']));
        Schema::table('categories', function (Blueprint $t) {
            $t->dropConstrainedForeignId('parent_id');
            $t->dropColumn(['image', 'image_alt', 'description', 'show_in_menu', 'seo_title', 'seo_description']);
        });
    }
};
