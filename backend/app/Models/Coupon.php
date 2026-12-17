<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = [];
    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean', 'product_ids' => 'array', 'value' => 'decimal:2', 'min_total' => 'decimal:2'];

    /** Discount for a total, or an error message string when the code can't be used. */
    public function discountFor(float $total, ?int $productId): float|string
    {
        if (! $this->is_active) return 'This code is not active';
        if ($this->starts_on && today()->lt($this->starts_on)) return 'This code is not valid yet';
        if ($this->ends_on && today()->gt($this->ends_on)) return 'This code has expired';
        if ($this->max_uses && $this->used_count >= $this->max_uses) return 'This code has been fully used';
        if ($this->product_ids && $productId && ! in_array($productId, array_map('intval', $this->product_ids), true)) return 'This code does not apply to this experience';
        if ($this->min_total && $total < $this->min_total) return 'Minimum booking AED ' . number_format($this->min_total) . ' for this code';
        $d = $this->type === 'percent' ? $total * $this->value / 100 : (float) $this->value;
        return round(min($d, $total), 2);
    }
}
