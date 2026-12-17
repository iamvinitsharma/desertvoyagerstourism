<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean', 'show_in_menu' => 'boolean'];

    public function parent(): BelongsTo { return $this->belongsTo(Category::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order'); }
    /** Products whose main category is this one. */
    public function primaryProducts(): HasMany { return $this->hasMany(Product::class); }
    /** All products shown in this category (a product can be in several). */
    public function products(): BelongsToMany { return $this->belongsToMany(Product::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }
    public function scopeTopLevel(Builder $q): Builder { return $q->whereNull('parent_id'); }
}
