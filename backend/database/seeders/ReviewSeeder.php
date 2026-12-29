<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Review;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/** Genuine Tripadvisor review excerpts and the profile rating (data/reviews.json). Safe to re-run: matched by review link. */
class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__ . '/data/reviews.json'), true);

        foreach ($data['reviews'] as $r) {
            Review::updateOrCreate(['source_url' => $r['url']], [
                'name' => $r['name'], 'country' => $r['country'], 'rating' => $r['rating'],
                'title' => $r['title'], 'text' => $r['text'], 'review_date' => $r['date'],
                'source' => 'Tripadvisor', 'product_id' => $r['product'] ? Product::where('slug', $r['product'])->value('id') : null,
                'is_published' => true, 'is_featured' => true,
            ]);
        }

        $s = $data['summary'];
        SiteSetting::current()->update(['rating_average' => $s['average'], 'rating_total' => $s['total']]);
    }
}
