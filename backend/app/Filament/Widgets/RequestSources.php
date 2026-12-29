<?php

namespace App\Filament\Widgets;

use App\Models\Enquiry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Which sources, ad campaigns and landing pages bring in booking requests. */
class RequestSources extends TableWidget
{
    protected static ?int $sort = 4;
    protected static ?string $heading = 'Where booking requests come from';
    protected int|string|array $columnSpan = 'full';

    public const GROUPS = ['channel' => 'Source (Google Ads, search, social…)', 'utm_campaign' => 'Ad campaign', 'landing_page' => 'First page visited', 'source_page' => 'Page the form was sent from'];

    private function group(): string
    {
        $g = $this->tableFilters['group']['value'] ?? 'channel';
        return array_key_exists($g, self::GROUPS) ? $g : 'channel';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $g = $this->group();
                $days = $this->tableFilters['period']['value'] ?? '90';
                return Enquiry::query()
                    ->selectRaw("MIN(id) as id, COALESCE({$g}, 'Not recorded') as label, COUNT(*) as requests,
                        SUM(CASE WHEN status IN ('confirmed','completed','partially_paid') THEN 1 ELSE 0 END) as confirmed,
                        SUM(CASE WHEN status <> 'cancelled' THEN estimated_total ELSE 0 END) as value")
                    ->when($days !== 'all', fn ($q) => $q->where('created_at', '>=', now()->subDays((int) $days)))
                    ->when($g === 'utm_campaign', fn ($q) => $q->whereNotNull('utm_campaign'))
                    ->groupBy('label')->orderByDesc('requests');
            })
            ->defaultSort(null)
            ->paginated([10, 25])->defaultPaginationPageOption(10)
            ->filters([
                SelectFilter::make('group')->label('Show by')->options(self::GROUPS)->default('channel')->selectablePlaceholder(false)->query(fn (Builder $q) => $q),
                SelectFilter::make('period')->label('Period')
                    ->options(['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months', 'all' => 'All time'])
                    ->default('90')->selectablePlaceholder(false)->query(fn (Builder $q) => $q),
            ])
            ->emptyStateHeading('No booking requests in this period yet')
            ->columns([
                TextColumn::make('label')->label(fn () => self::GROUPS[$this->group()])->weight('semibold')->wrap(),
                TextColumn::make('requests')->label('Requests')->badge()->color('warning'),
                TextColumn::make('confirmed')->label('Confirmed')
                    ->description(fn ($record) => $record->requests ? round($record->confirmed / $record->requests * 100) . '% converted' : null),
                TextColumn::make('value')->label('Est. value')->formatStateUsing(fn ($state) => (float) $state > 0 ? 'AED ' . number_format($state) : '—'),
            ]);
    }
}
