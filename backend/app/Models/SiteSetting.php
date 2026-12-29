<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $guarded = [];
    protected $casts = ['rating_average' => 'decimal:1', 'homepage_sections' => 'array', 'booking_points' => 'array', 'publish_requested_at' => 'datetime', 'published_at' => 'datetime'];

    /** Shown under the main booking button (editable in Site settings). */
    public const DEFAULT_BOOKING_NOTE = 'Submit your booking request without upfront payment. Our team will confirm availability and share a secure payment link. Your reservation is secured once the required payment is received.';

    /** Booking reassurance points (editable in Site settings). */
    public const DEFAULT_BOOKING_POINTS = [
        'No upfront payment required to enquire',
        'Secure payment options',
        'Free cancellation',
        'Direct support from our Abu Dhabi team',
    ];

    public const SECTIONS = [
        'hero' => 'Hero banner', 'categories' => 'Explore by category', 'featured' => 'Featured tours & experiences',
        'why' => 'Why choose Desert Voyagers', 'transport' => 'Private transportation & fleet', 'safari' => 'Desert safari experiences',
        'tickets' => 'Theme parks & attraction tickets', 'reviews' => 'Guest reviews & awards', 'custom' => 'Customised tours',
        'blog' => 'Travel guides & blog', 'faq' => 'Frequently asked questions',
    ];

    public function sectionOn(string $key): bool { return (bool) ($this->homepage_sections[$key] ?? true); }

    /** The single settings row (created on first use). */
    public static function current(): self
    {
        return static::query()->firstOrCreate([]);
    }

    /** "a@x.com, b@y.com" -> ['a@x.com', 'b@y.com'] */
    public static function splitEmails(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $value))));
    }
}
