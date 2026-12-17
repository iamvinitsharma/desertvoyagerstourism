<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $guarded = [];
    protected $casts = [
        'exterior_images' => 'array', 'interior_images' => 'array', 'features' => 'array', 'services' => 'array',
        'is_active' => 'boolean', 'hourly_rate' => 'decimal:2', 'half_day_rate' => 'decimal:2', 'full_day_rate' => 'decimal:2',
    ];
}
