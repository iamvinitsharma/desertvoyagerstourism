<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/** Shared list table for tours and tickets. */
class ProductTable
{
    public static function configure(Table $table, string $type): Table
    {
        $path = $type === 'tour' ? 'tours' : 'tickets';

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'categories']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('cover_image')->label('')->disk('public')->square()->imageSize(52),
                TextColumn::make('title')->searchable()->sortable()->weight('semibold')->wrap()
                    ->description(fn ($record) => collect([$record->location, $record->duration])->filter()->join(' · ')),
                TextColumn::make('category.name')->label('Main category')->badge()->color('gray')->sortable()
                    ->description(fn ($record) => $record->categories->where('id', '!=', $record->category_id)->pluck('name')->join(', ') ?: null),
                TextColumn::make('price')->label('From')->sortable()
                    ->formatStateUsing(fn ($state, $record) => $record->pricing_method === 'on_request' || (float) $state <= 0 ? 'On request' : 'AED ' . number_format($state))
                    ->description(fn ($record) => \App\Models\Product::PRICING[$record->pricing_method] ?? null),
                TextColumn::make('tour_style')->label('Type')->badge()->color('info')->formatStateUsing(fn ($state) => \App\Models\Product::STYLES[$state] ?? $state)->toggleable(),
                ToggleColumn::make('is_featured')->label('Featured'),
                TextInputColumn::make('featured_order')->label('Featured #')->type('number')->width('90px')->toggleable(),
                ToggleColumn::make('is_active')->label('Published'),
                TextColumn::make('updated_at')->since()->label('Updated')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')->label('Category')->options(fn () => ProductForm::categoryOptions())
                    ->query(fn ($query, array $data) => $data['value'] ? $query->where(fn ($q) => $q->where('category_id', $data['value'])
                        ->orWhereHas('categories', fn ($c) => $c->where('categories.id', $data['value']))) : $query),
                SelectFilter::make('pricing_method')->label('Pricing')->options(\App\Models\Product::PRICING),
                TernaryFilter::make('is_featured')->label('Featured'),
                TernaryFilter::make('is_active')->label('Published'),
            ])
            ->recordActions([
                Action::make('site')->label('View')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn ($record) => rtrim(config('app.frontend_url'), '/') . "/{$path}/{$record->slug}")
                    ->openUrlInNewTab(),
                EditAction::make(),
                ReplicateAction::make()->label('Duplicate')
                    ->beforeReplicaSaved(function ($replica) {
                        $replica->title .= ' (copy)';
                        $replica->slug = Str::slug($replica->title) . '-' . Str::lower(Str::random(4));
                        $replica->is_active = false;
                        $replica->is_featured = false;
                    })
                    ->after(function ($replica, $record) {
                        $replica->categories()->sync($record->categories->pluck('id'));
                        foreach ($record->priceRules as $rule) $replica->priceRules()->create($rule->only(['name', 'starts_on', 'ends_on', 'adjustment', 'value', 'is_active']));
                    })
                    ->successNotificationTitle('Duplicated as an unpublished copy'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')->label('Publish')->icon('heroicon-o-eye')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => true])),
                    BulkAction::make('unpublish')->label('Unpublish')->icon('heroicon-o-eye-slash')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
