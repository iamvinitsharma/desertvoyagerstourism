<?php

namespace App\Filament\Widgets;

use App\Models\Enquiry;
use Filament\Widgets\ChartWidget;

class BookingsChart extends ChartWidget
{
    protected static ?int $sort = 2;
    protected ?string $heading = 'Booking requests – last 30 days';
    protected int|string|array $columnSpan = 'full';
    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $days = collect(range(29, 0))->map(fn ($d) => today()->subDays($d));
        $count = fn (string $type) => $days->map(fn ($day) => Enquiry::query()
            ->whereHas('product', fn ($p) => $p->where('type', $type))
            ->whereDate('created_at', $day)->count())->all();

        return [
            'datasets' => [
                ['label' => 'Tours', 'data' => $count('tour'), 'borderColor' => '#e8873a', 'backgroundColor' => 'rgba(232,135,58,.15)', 'fill' => true, 'tension' => .35],
                ['label' => 'Tickets', 'data' => $count('ticket'), 'borderColor' => '#3c9a4a', 'backgroundColor' => 'rgba(60,154,74,.12)', 'fill' => true, 'tension' => .35],
            ],
            'labels' => $days->map(fn ($d) => $d->format('d M'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
