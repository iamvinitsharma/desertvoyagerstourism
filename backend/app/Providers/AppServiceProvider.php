<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Save / Create buttons stay visible at the bottom of the screen on every admin form
        \Filament\Pages\BasePage::stickyFormActions();
        $this->publishWebsiteOnSave();
    }

    /**
     * The public website is static pages built from the admin (Hostinger has no Node.js).
     * Saving or deleting anything shown on the website queues an automatic "Publish website";
     * GitHub Actions (.github/workflows/publish.yml) then rebuilds and uploads the pages.
     */
    private function publishWebsiteOnSave(): void
    {
        $models = [\App\Models\Product::class, \App\Models\Category::class, \App\Models\PriceRule::class,
            \App\Models\Availability::class, \App\Models\Vehicle::class, \App\Models\TransferRoute::class,
            \App\Models\TransportService::class, \App\Models\Page::class, \App\Models\Post::class,
            \App\Models\Banner::class, \App\Models\Faq::class, \App\Models\Review::class,
            \App\Models\Reel::class, \App\Models\Redirect::class, \App\Models\SiteSetting::class];

        $queue = function ($model) {
            if (app()->runningInConsole()) return;   // seeders, imports, site:published
            if ($model instanceof \App\Models\SiteSetting
                && ! array_diff(array_keys($model->getChanges()), ['publish_requested_at', 'published_at', 'publish_requested_by', 'updated_at'])) return;
            \App\Models\SiteSetting::query()->update([
                'publish_requested_at' => now(),
                'publish_requested_by' => auth()->user()?->email ? auth()->user()->email . ' (auto)' : 'auto',
            ]);
        };

        foreach ($models as $m) {
            $m::saved($queue);
            $m::deleted($queue);
        }
    }
}
