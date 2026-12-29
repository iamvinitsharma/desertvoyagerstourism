<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Where each booking request came from: channel (Google Ads, organic search…), campaign, landing page and the page the form was sent from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $t) {
            $t->string('channel', 60)->nullable()->index()->after('status');
            $t->string('source_page', 255)->nullable()->after('channel');
            $t->string('landing_page', 255)->nullable()->after('source_page');
            $t->string('referrer', 255)->nullable()->after('landing_page');
            $t->string('utm_source', 120)->nullable()->after('referrer');
            $t->string('utm_medium', 120)->nullable()->after('utm_source');
            $t->string('utm_campaign', 150)->nullable()->index()->after('utm_medium');
            $t->string('utm_term', 150)->nullable()->after('utm_campaign');
            $t->string('ad_click_id', 255)->nullable()->after('utm_term');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn(['channel', 'source_page', 'landing_page', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'ad_click_id']));
    }
};
