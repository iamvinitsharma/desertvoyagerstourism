<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Final product content supplied by the client, one file per product in data/products/*.php
 * (each returns ['slug' => ..., 'categories' => [...], 'fields' => [...]]).
 * Runs after CatalogSeeder and replaces that product's placeholder content.
 */
class ProductContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (glob(__DIR__ . '/data/products/*.php') as $file) {
            $data = require $file;
            $product = Product::where('slug', $data['slug'])->first();
            if (! $product) { $this->command?->warn("Product {$data['slug']} not found"); continue; }
            $product->update($data['fields']);
            if (! empty($data['categories'])) {
                $ids = Category::whereIn('slug', $data['categories'])->pluck('id', 'slug');
                $product->update(['category_id' => $ids[$data['categories'][0]] ?? $product->category_id]);
                $product->categories()->sync($ids->values()->all());
            }
            $this->command?->info("Content loaded: {$product->title}");
        }
    }
}
