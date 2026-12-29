<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CatalogController;
use Illuminate\Support\Facades\Route;

// Public website API (read by the Astro server, prefix: /api)
Route::get('/catalog', [CatalogController::class, 'catalog']);
Route::get('/content', [CatalogController::class, 'content']);
Route::get('/availability/{slug}', [CatalogController::class, 'availability']);
// "Publish website" status, polled by .github/workflows/publish.yml (times only, nothing private)
Route::get('/publish-status', function () {
    $s = \App\Models\SiteSetting::current();
    return response()->json(['pending' => \App\Filament\Pages\PublishWebsite::pending(),
        'requested' => $s->publish_requested_at?->toIso8601String(), 'published' => $s->published_at?->toIso8601String()])
        ->header('Cache-Control', 'no-store');
});

Route::middleware('throttle:30,1')->group(function () {
    Route::post('/enquiries', [BookingController::class, 'storeEnquiry']); // tours, safaris, tickets, layovers; no payment
    Route::post('/requests', [BookingController::class, 'storeRequest']);  // transfers, customised tours, contact
    // Same endpoints under the names the website's forms use (live site posts here directly, no Node proxy)
    Route::post('/enquiry', [BookingController::class, 'storeEnquiry']);
    Route::post('/request', [BookingController::class, 'storeRequest']);
    Route::post('/coupon', [BookingController::class, 'checkCoupon']);
    Route::post('/subscribe', [BookingController::class, 'subscribe']);
});
