<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * The public website is static pages (Hostinger has no Node.js). This button asks GitHub Actions
 * (.github/workflows/publish.yml, checks every 5 minutes) to rebuild the pages from the admin and upload them.
 */
class PublishWebsite extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;
    protected static string|UnitEnum|null $navigationGroup = 'Bookings';
    protected static ?string $navigationLabel = 'Publish website';
    protected static ?string $title = 'Publish website';
    protected static ?int $navigationSort = 0;
    protected string $view = 'filament.pages.publish-website';

    public static function pending(): bool
    {
        $s = SiteSetting::current();
        return $s->publish_requested_at && (! $s->published_at || $s->publish_requested_at->gt($s->published_at));
    }

    public static function getNavigationBadge(): ?string { return self::pending() ? 'Publishing' : null; }
    public static function getNavigationBadgeColor(): ?string { return 'info'; }

    public function status(): array
    {
        $s = SiteSetting::current();
        return ['pending' => self::pending(), 'requested' => $s->publish_requested_at, 'published' => $s->published_at, 'by' => $s->publish_requested_by];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')->label('Publish website now')->icon('heroicon-o-rocket-launch')->size('lg')
                ->requiresConfirmation()->modalHeading('Publish your changes?')
                ->modalDescription('The website is rebuilt from the admin and uploaded. It usually goes live within 5–15 minutes. Booking requests keep working the whole time.')
                ->modalSubmitActionLabel('Publish')
                ->action(function () {
                    SiteSetting::current()->forceFill(['publish_requested_at' => now(), 'publish_requested_by' => auth()->user()?->email])->save();
                    Notification::make()->success()->title('Publishing started')->body('Your changes will be live in about 5–15 minutes. This page shows when it is done.')->send();
                }),
        ];
    }
}
