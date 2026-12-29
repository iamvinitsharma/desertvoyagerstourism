<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Mail\BookingMail;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class Enquiry extends Model
{
    protected $guarded = [];
    protected $casts = [
        'date' => 'date', 'addons' => 'array', 'details' => 'array', 'estimated_total' => 'decimal:2', 'discount' => 'decimal:2',
        'amount_paid' => 'decimal:2', 'amount_due' => 'decimal:2', 'payment_due_on' => 'date',
        'request_email_sent_at' => 'datetime', 'confirmed_email_sent_at' => 'datetime',
    ];
    protected $attributes = ['status' => 'request_received'];

    public const KINDS = ['product' => 'Tour / ticket', 'transfer' => 'Transfer', 'layover' => 'Airport layover', 'custom' => 'Customised tour', 'contact' => 'Contact form'];

    public const STATUSES = [
        'request_received' => 'Booking Request Received',
        'awaiting_payment' => 'Awaiting Payment',
        'partially_paid' => 'Partially Paid',
        'confirmed' => 'Booking Confirmed',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ];

    /** Outstanding balance (estimated total minus payments received). */
    public function getBalanceAttribute(): float
    {
        return max(0, (float) $this->estimated_total - (float) $this->amount_paid);
    }

    /** Automatic emails: acknowledgement on a new request, confirmation when the booking is confirmed. */
    protected static function booted(): void
    {
        static::created(function (Enquiry $e) {
            self::mail($e->email, $e, 'received', 'request_email_sent_at');
            foreach (SiteSetting::splitEmails(SiteSetting::current()->notification_email) as $team) self::mail($team, $e, 'team');
        });
        static::updated(function (Enquiry $e) {
            if ($e->wasChanged('status') && $e->status === 'confirmed' && ! $e->confirmed_email_sent_at) {
                self::mail($e->email, $e, 'confirmed', 'confirmed_email_sent_at');
            }
        });
    }

    private static function mail(?string $to, Enquiry $e, string $type, ?string $stamp = null): void
    {
        if (! $to) return;
        try {
            Mail::to($to)->send(new BookingMail($e, $type));
            if ($stamp) $e->forceFill([$stamp => now()])->saveQuietly();
        } catch (\Throwable $x) {
            // A mail problem must never lose the booking; it is logged and can be re-sent from the admin.
            Log::warning("Booking email '{$type}' for {$e->ref} failed: " . $x->getMessage());
        }
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }

    public function getGuestsAttribute(): string
    {
        return collect([
            $this->adults ? "{$this->adults} adult" . ($this->adults > 1 ? 's' : '') : null,
            $this->children ? "{$this->children} child" . ($this->children > 1 ? 'ren' : '') : null,
            $this->infants ? "{$this->infants} infant" . ($this->infants > 1 ? 's' : '') : null,
        ])->filter()->join(', ');
    }
}
