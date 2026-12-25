<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Weekdays a product never runs (0 = Sunday … 6 = Saturday), e.g. Louvre tours closed on Mondays. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->json('closed_weekdays')->nullable()->after('cutoff_hours'));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('closed_weekdays'));
    }
};
