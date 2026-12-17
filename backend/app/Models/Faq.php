<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];
    public const PAGES = ['home' => 'Homepage', 'transportation' => 'Transportation', 'layover' => 'Airport layover', 'custom' => 'Customised tours', 'general' => 'General'];
}
