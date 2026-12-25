<?php

namespace App\Filament\Widgets;

use App\Models\Enquiry;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BookingStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $new = Enquiry::where('status', 'request_received')->count();
        $upcoming = Enquiry::whereIn('status', ['confirmed', 'awaiting_payment', 'partially_paid'])->whereBetween('date', [today(), today()->addDays(7)])->count();
        $month = Enquiry::where('created_at', '>=', now()->startOfMonth())->count();
        $confirmedValue = (float) Enquiry::where('status', 'confirmed')->where('created_at', '>=', now()->startOfMonth())->sum('estimated_total');
        $today = Enquiry::whereDate('date', today())->whereIn('status', ['confirmed', 'awaiting_payment', 'partially_paid'])->count();

        // 7-day sparkline of incoming requests
        $spark = collect(range(6, 0))->map(fn ($d) => Enquiry::whereDate('created_at', today()->subDays($d))->count())->all();

        return [
            Stat::make('New booking requests', $new)
                ->description($new ? 'Waiting for your reply' : 'All caught up')
                ->descriptionIcon($new ? 'heroicon-m-bell-alert' : 'heroicon-m-check-circle')
                ->color($new ? 'warning' : 'success')->chart($spark),
            Stat::make('Bookings in the next 7 days', $upcoming)
                ->description('Confirmed or awaiting payment')->descriptionIcon('heroicon-m-calendar-days')->color('info'),
            Stat::make('Requests this month', $month)
                ->description('Confirmed value AED ' . number_format($confirmedValue))->descriptionIcon('heroicon-m-inbox-arrow-down')->color('success'),
            Stat::make('Bookings today', $today)
                ->description('Tours & tickets for today')->descriptionIcon('heroicon-m-sun')->color('primary'),
        ];
    }
}
