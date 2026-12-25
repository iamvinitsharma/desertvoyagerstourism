<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rate sheet 2025-26: full day in Dubai and the extra-hour rate per vehicle.
 * Client content file: team-only notes per product (never shown on the website).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->decimal('full_day_dubai_rate', 10, 2)->nullable()->after('full_day_rate');
            $table->decimal('extra_hour_rate', 10, 2)->nullable()->after('full_day_dubai_rate');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->text('internal_notes')->nullable()->after('seo_description');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', fn (Blueprint $t) => $t->dropColumn(['full_day_dubai_rate', 'extra_hour_rate']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('internal_notes'));
    }
};
