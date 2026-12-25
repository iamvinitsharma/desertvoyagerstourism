<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client brief (booking & payment):
 * - per-product booking options (request, reserve-pay-later, deposit, full payment, quote, WhatsApp)
 *   with deposit, payment deadline and free-cancellation window;
 * - booking statuses Request received → Awaiting payment → Partially paid → Confirmed → Completed / Cancelled,
 *   with payment tracking (ready for a future payment gateway) and automatic email timestamps;
 * - review profile links, Tripadvisor award badge and editable booking copy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('booking_options')->nullable()->after('confirmation_method');
            $table->string('deposit_type', 10)->nullable()->after('booking_options');          // percent | fixed
            $table->decimal('deposit_value', 10, 2)->nullable()->after('deposit_type');
            $table->string('payment_deadline')->nullable()->after('deposit_value');            // "Balance due 48 hours before the tour"
            $table->unsignedSmallInteger('free_cancellation_hours')->nullable()->after('payment_deadline');
        });
        DB::table('products')->update(['confirmation_method' => 'request', 'booking_options' => json_encode(['request', 'whatsapp'])]);

        Schema::table('enquiries', function (Blueprint $table) {
            $table->decimal('amount_paid', 10, 2)->default(0)->after('discount');
            $table->decimal('amount_due', 10, 2)->nullable()->after('amount_paid');          // deposit / full amount requested
            $table->date('payment_due_on')->nullable()->after('amount_due');
            $table->string('payment_link', 500)->nullable()->after('payment_due_on');
            $table->string('payment_reference')->nullable()->after('payment_link');           // gateway / bank reference
            $table->timestamp('request_email_sent_at')->nullable();
            $table->timestamp('confirmed_email_sent_at')->nullable();
        });
        DB::statement("ALTER TABLE enquiries MODIFY status VARCHAR(30) NOT NULL DEFAULT 'request_received'");
        $map = ['new' => 'request_received', 'contacted' => 'request_received'];
        foreach ($map as $old => $new) DB::table('enquiries')->where('status', $old)->update(['status' => $new]);

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('profile_url', 500)->nullable()->after('source');   // reviewer's Google / Tripadvisor profile
            $table->string('avatar')->nullable()->after('profile_url');
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('award_badge')->nullable()->after('award_url');       // uploaded Travellers' Choice badge
            $table->text('booking_note')->nullable();
            $table->json('booking_points')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['booking_options', 'deposit_type', 'deposit_value', 'payment_deadline', 'free_cancellation_hours']));
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn(['amount_paid', 'amount_due', 'payment_due_on', 'payment_link', 'payment_reference', 'request_email_sent_at', 'confirmed_email_sent_at']));
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn(['profile_url', 'avatar']));
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn(['award_badge', 'booking_note', 'booking_points']));
        DB::table('enquiries')->where('status', 'request_received')->update(['status' => 'new']);
        DB::table('enquiries')->whereIn('status', ['awaiting_payment', 'partially_paid'])->update(['status' => 'contacted']);
        DB::statement("ALTER TABLE enquiries MODIFY status ENUM('new','contacted','confirmed','completed','cancelled') NOT NULL DEFAULT 'new'");
    }
};
