<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];
    protected $attributes = ['booking_options' => '["request","whatsapp"]', 'confirmation_method' => 'request'];

    public const PRICING = [
        'per_person' => 'Per person (shared tours)',
        'per_group' => 'Per vehicle / group (private tours)',
        'per_ticket' => 'Adult / child / infant tickets',
        'duration' => 'Duration-based packages (layovers)',
        'on_request' => 'Price on request',
    ];
    public const STYLES = ['shared' => 'Shared', 'small-group' => 'Small group', 'private' => 'Private', 'self-guided' => 'Self-guided entry'];
    /** Booking options the client can switch on per product (the "main" one sets the main button). */
    public const CONFIRMATION = [
        'request' => 'Request Booking',
        'reserve_pay_later' => 'Reserve Now, Pay Later',
        'deposit' => 'Advance Deposit Required',
        'full_payment' => 'Full Advance Payment Required',
        'quote' => 'Request a Quote',
        'whatsapp' => 'Book via WhatsApp',
    ];
    public const DEPOSIT_TYPES = ['percent' => '% of the total', 'fixed' => 'Fixed amount (AED)'];
    public const FORMS = ['standard' => 'Standard tour form', 'ticket' => 'Ticket form (date, time, ticket options)', 'layover' => 'Airport layover form (flights, luggage)'];

    protected $casts = [
        'price' => 'decimal:2', 'old_price' => 'decimal:2', 'child_price' => 'decimal:2', 'infant_price' => 'decimal:2',
        'rating' => 'decimal:1', 'is_featured' => 'boolean', 'is_active' => 'boolean', 'hotel_pickup' => 'boolean',
        'payment_link_on_request' => 'boolean', 'booking_options' => 'array', 'deposit_value' => 'decimal:2',
        'addons' => 'array', 'group_prices' => 'array', 'package_options' => 'array', 'ticket_options' => 'array',
        'gallery' => 'array', 'gallery_alt' => 'array', 'highlights' => 'array', 'features' => 'array',
        'inclusions' => 'array', 'exclusions' => 'array', 'itinerary' => 'array', 'good_to_know' => 'array',
        'cancellation' => 'array', 'faqs' => 'array', 'time_slots' => 'array', 'related_products' => 'array', 'closed_weekdays' => 'array', 'vat_percent' => 'decimal:2',
    ];

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function categories(): BelongsToMany { return $this->belongsToMany(Category::class); }
    public function availabilities(): HasMany { return $this->hasMany(Availability::class); }
    public function priceRules(): HasMany { return $this->hasMany(PriceRule::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function enquiries(): HasMany { return $this->hasMany(Enquiry::class); }

    public function scopeTours(Builder $q): Builder { return $q->where('type', 'tour'); }
    public function scopeTickets(Builder $q): Builder { return $q->where('type', 'ticket'); }
    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }

    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];

    /** Is the product closed on this date's weekday? */
    public function closedOn(string $date): bool
    {
        return in_array((int) \Illuminate\Support\Carbon::parse($date)->dayOfWeek, array_map('intval', $this->closed_weekdays ?? []), true);
    }

    /** Multiplier that turns a pre-VAT price into the VAT-inclusive price shown to guests. */
    public function vatFactor(): float
    {
        return 1 + max(0, (float) $this->vat_percent) / 100;
    }

    /** The adult / "from" price on a given date after seasonal rules. Null = price on request. */
    public function priceOn(?string $date = null): ?float
    {
        if ($this->pricing_method === 'on_request' || (float) $this->price <= 0) return null;
        $base = (float) $this->price;
        if (! $date) return $base;
        $rule = $this->priceRules->first(fn ($r) => $r->is_active && $r->starts_on->toDateString() <= $date && $r->ends_on->toDateString() >= $date);
        if (! $rule) return $base;
        return $rule->adjustment === 'fixed' ? (float) $rule->value : round($base * (1 + $rule->value / 100), 2);
    }

    /** Name shown for a vehicle / group price row when its label was left empty. */
    public static function groupLabel(array $g, int $i = 0): string
    {
        if (filled($g['label'] ?? null)) return $g['label'];
        $parts = array_filter([$g['vehicle'] ?? null, ! empty($g['max_pax']) ? "up to {$g['max_pax']} guests" : null]);
        return $parts ? ucfirst(implode(' · ', $parts)) : 'Option ' . ($i + 1);
    }
}
