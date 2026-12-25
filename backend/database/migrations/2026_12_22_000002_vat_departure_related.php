<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product content brief (tour 01 onwards):
 * - VAT: prices are entered before VAT; the website shows VAT-inclusive prices with a VAT breakdown
 * - minimum departure (solo requests allowed but not confirmed automatically)
 * - hand-picked related experiences, itinerary note and pickup note
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('vat_percent', 5, 2)->nullable()->after('infant_price');     // e.g. 5; empty = prices are final
            $table->unsignedSmallInteger('min_departure_pax')->nullable()->after('min_pax');
            $table->json('related_products')->nullable()->after('faqs');                 // product slugs, in order
            $table->text('itinerary_note')->nullable()->after('itinerary');
            $table->text('pickup_note')->nullable()->after('pickup_time');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['vat_percent', 'min_departure_pax', 'related_products', 'itinerary_note', 'pickup_note']));
    }
};
