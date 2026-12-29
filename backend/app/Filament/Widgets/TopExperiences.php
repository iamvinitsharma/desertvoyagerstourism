<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Which tours and tickets bring in the most booking requests (the "hero" experiences). */
class TopExperiences extends TableWidget
{
    protected static ?int $sort = 3;
    protected static ?string $heading = 'Most requested tours & tickets';
    protected int|string|array $columnSpan = 'full';

    private function since(): ?\Carbon\CarbonInterface
    {
        $days = $this->tableFilters['period']['value'] ?? '90';
        return $days === 'all' ? null : now()->subDays((int) $days);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $since = $this->since();
                $scope = fn ($q) => $since ? $q->where('created_at', '>=', $since) : $q;
                return Product::query()
                    ->withCount(['enquiries as requests' => $scope])
                    ->withCount(['enquiries as confirmed' => fn ($q) => $scope($q)->whereIn('status', ['confirmed', 'completed', 'partially_paid'])])
                    ->withSum(['enquiries as value' => fn ($q) => $scope($q)->whereNotIn('status', ['cancelled'])], 'estimated_total')
                    ->whereHas('enquiries', $scope)
                    ->orderByDesc('requests')->orderByDesc('value');
            })
            ->paginated([10, 25])->defaultPaginationPageOption(10)
            ->filters([
                SelectFilter::make('period')->label('Period')
                    ->options(['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months', 'all' => 'All time'])
                    ->default('90')->selectablePlaceholder(false)
                    ->query(fn (Builder $q) => $q), // applied inside the counts above
                SelectFilter::make('type')->label('Type')->options(['tour' => 'Tours', 'ticket' => 'Tickets']),
            ])
            ->emptyStateHeading('No booking requests in this period yet')
            ->columns([
                TextColumn::make('rank')->label('#')->rowIndex(),
                TextColumn::make('title')->label('Tour / ticket')->wrap()->limit(60)->weight('semibold')
                    ->description(fn (Product $r) => ($r->type === 'ticket' ? 'Ticket' : 'Tour') . ($r->category ? ' · ' . $r->category->name : '')),
                TextColumn::make('requests')->label('Requests')->badge()->color('warning')->sortable(),
                TextColumn::make('confirmed')->label('Confirmed')->sortable()
                    ->description(fn (Product $r) => $r->requests ? round($r->confirmed / $r->requests * 100) . '% converted' : null),
                TextColumn::make('value')->label('Est. value')->sortable()
                    ->formatStateUsing(fn ($state) => (float) $state > 0 ? 'AED ' . number_format($state) : 'Quote'),
            ])
            ->recordActions([
                Action::make('requests')->label('See requests')->icon('heroicon-o-inbox-arrow-down')->color('gray')
                    ->url(fn (Product $r) => EnquiryResource::getUrl('index') . '?tableSearch=' . urlencode($r->title)),
                Action::make('page')->label('Open page')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Product $r) => rtrim(config('app.frontend_url'), '/') . '/' . ($r->type === 'ticket' ? 'tickets' : 'tours') . '/' . $r->slug, true),
            ]);
    }
}
