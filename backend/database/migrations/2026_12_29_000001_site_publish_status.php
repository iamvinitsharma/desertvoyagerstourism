<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Publish website" button: when it was pressed, and up to which press the live pages are rebuilt. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $t) {
            $t->timestamp('publish_requested_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->string('publish_requested_by', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn(['publish_requested_at', 'published_at', 'publish_requested_by']));
    }
};
