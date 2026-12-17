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

    public const PRICING = [
        'per_person' => 'Per person (shared tours)',
        'per_group' => 'Per vehicle / group (private tours)',
        'per_ticket' => 'Adult / child / infant tickets',
        'duration' => 'Duration-based packages (layovers)',
        'on_request' => 'Price on request',
    ];
    public const STYLES = ['shared' => 'Shared', 'small-group' => 'Small group', 'private' => 'Private', 'self-guided' => 'Self-guided entry'];
    public const CONFIRMATION = [
        'request' => 'Request availability (we confirm)',
        'reserve_pay_later' => 'Reserve now & pay later',
        'whatsapp' => 'WhatsApp enquiry',
    ];
    public const FORMS = ['standard' => 'Standard tour form', 'ticket' => 'Ticket form (date, time, ticket options)', 'layover' => 'Airport layover form (flights, luggage)'];

    protected $casts = [
        'price' => 'decimal:2', 'old_price' => 'decimal:2', 'child_price' => 'decimal:2', 'infant_price' => 'decimal:2',
        'rating' => 'decimal:1', 'is_featured' => 'boolean', 'is_active' => 'boolean', 'hotel_pickup' => 'boolean',
        'payment_link_on_request' => 'boolean',
        'addons' => 'array', 'group_prices' => 'array', 'package_options' => 'array', 'ticket_options' => 'array',
        'gallery' => 'array', 'gallery_alt' => 'array', 'highlights' => 'array', 'features' => 'array',
        'inclusions' => 'array', 'exclusions' => 'array', 'itinerary' => 'array', 'good_to_know' => 'array',
        'cancellation' => 'array', 'faqs' => 'array', 'time_slots' => 'array',
    ];

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function categories(): BelongsToMany { return $this->belongsToMany(Category::class); }
    public function availabilities(): HasMany { return $this->hasMany(Availability::class); }
    public function priceRules(): HasMany { return $this->hasMany(PriceRule::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }

    public function scopeTours(Builder $q): Builder { return $q->where('type', 'tour'); }
    public function scopeTickets(Builder $q): Builder { return $q->where('type', 'ticket'); }
    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }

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
}
