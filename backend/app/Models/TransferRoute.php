<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferRoute extends Model
{
    protected $guarded = [];
    protected $casts = ['prices' => 'array', 'is_active' => 'boolean'];

    public function getLabelAttribute(): string { return "{$this->from_location} → {$this->to_location}"; }
}
