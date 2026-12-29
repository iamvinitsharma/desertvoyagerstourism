<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Product;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

/**
 * Freely licensed product photos (Wikimedia Commons), listed in data/photos.json.
 * Sets the cover / gallery images and ALT text, and builds the "Photo credits" page
 * required by the CC BY / CC BY-SA licences. Image files live in storage/app/public/media
 * (copied from frontend/public/images/tours).
 */
class PhotoSeeder extends Seeder
{
    public function run(): void
    {
        $file = __DIR__ . '/data/photos.json';
        if (! is_file($file)) return;
        $photos = json_decode(file_get_contents($file), true) ?: [];
        $credits = [];

        foreach ($photos as $slug => $items) {
            $product = Product::where('slug', $slug)->first();
            if (! $product || ! $items) continue;
            $paths = array_map(fn ($p) => 'media/' . $p['local'], $items);
            $alts = array_map(fn ($p) => $p['alt'], $items);
            // New photos first, then any existing gallery images that are not duplicates
            $gallery = array_values(array_unique(array_merge($paths, $product->gallery ?? [])));
            $product->update([
                'cover_image' => $paths[0],
                'cover_image_alt' => $alts[0],
                'gallery' => $gallery,
                'gallery_alt' => array_pad($alts, count($gallery), $product->title),
            ]);
            foreach ($items as $p) $credits[] = $p + ['product' => $product->title];
        }

        // Fleet: representative photos of each vehicle model (data/fleet-photos.json) until the client's own photos are uploaded.
        // Photos already uploaded in the admin are kept first.
        $fleetFile = __DIR__ . '/data/fleet-photos.json';
        // The client's own vehicle photos (data/fleet-own-photos.json) take priority over sample photos of the model.
        $ownFile = __DIR__ . '/data/fleet-own-photos.json';
        $own = is_file($ownFile) ? (json_decode(file_get_contents($ownFile), true) ?: []) : [];
        foreach ($own as $slug => $c) {
            if (str_starts_with($slug, '_') || ! ($vehicle = Vehicle::where('slug', $slug)->first())) continue;
            $n = 0;
            $ext = array_map(function () use ($slug, &$n) { return 'media/vehicle-' . $slug . '-' . (++$n) . '.jpg'; }, $c['exterior'] ?? []);
            $int = array_map(function () use ($slug, &$n) { return 'media/vehicle-' . $slug . '-' . (++$n) . '.jpg'; }, $c['interior'] ?? []);
            // keep anything uploaded in the admin, replace earlier sample / seeded photos
            $keep = fn ($list) => array_values(array_filter($list ?? [], fn ($x) => ! str_starts_with($x, 'media/fleet-') && ! str_starts_with($x, 'media/vehicle-')));
            $vehicle->update([
                'exterior_images' => array_values(array_unique(array_merge($ext, $keep($vehicle->exterior_images)))),
                'interior_images' => array_values(array_unique(array_merge($int, $keep($vehicle->interior_images)))),
            ]);
        }

        foreach (is_file($fleetFile) ? (json_decode(file_get_contents($fleetFile), true) ?: []) : [] as $slug => $items) {
            $vehicle = Vehicle::where('slug', $slug)->first();
            if (! $vehicle || ! $items || isset($own[$slug])) continue;
            $paths = array_map(fn ($p) => 'media/' . $p['local'], $items);
            $uploaded = array_values(array_filter($vehicle->exterior_images ?? [], fn ($x) => ! str_starts_with($x, 'media/fleet-')));
            $vehicle->update(['exterior_images' => array_values(array_unique(array_merge($uploaded, $paths)))]);
            foreach ($items as $p) $credits[] = $p + ['product' => $vehicle->name];
        }

        if (! $credits) return;
        $e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES);
        $rows = array_map(fn ($c) => '<li><strong>' . $e($c['product']) . '</strong>: <a href="' . $e($c['page']) . '" rel="nofollow noopener" target="_blank">'
            . $e($c['file']) . '</a> by ' . $e($c['author'] ?: 'unknown') . ', '
            . ($c['licenseUrl'] ? '<a href="' . $e($c['licenseUrl']) . '" rel="nofollow noopener" target="_blank">' . $e($c['license']) . '</a>' : $e($c['license']))
            . ', via Wikimedia Commons' . (! empty($c['modified']) ? ' (resized)' : '') . '</li>', $credits);
        Page::updateOrCreate(['slug' => 'photo-credits'], [
            'title' => 'Photo credits', 'heading' => 'Photo credits', 'is_active' => true,
            'body' => '<p>Some photos on this website are used under free licences from Wikimedia Commons. We thank the photographers listed below.</p><ul>' . implode('', $rows) . '</ul>',
        ]);
    }
}
