<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $guarded = [];
    protected $casts = ['rating_average' => 'decimal:1', 'homepage_sections' => 'array'];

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
}
