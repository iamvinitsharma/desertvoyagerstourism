<?php

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('parent')->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ColorColumn::make('color')->label(''),
                ImageColumn::make('image')->label('')->disk('public')->imageSize(40)->square(),
                TextColumn::make('name')->weight('semibold')->searchable()
                    ->formatStateUsing(fn ($state, $record) => ($record->parent_id ? '↳ ' : '') . $state)
                    ->description(fn ($record) => $record->parent ? 'in ' . $record->parent->name : $record->blurb),
                TextColumn::make('products_count')->counts('products')->label('Experiences')->badge(),
                ToggleColumn::make('is_active')->label('Visible'),
                ToggleColumn::make('show_in_menu')->label('In menu'),
            ])
            ->filters([TernaryFilter::make('parent_id')->label('Level')->nullable()->trueLabel('Subcategories')->falseLabel('Main categories')])
            ->recordActions([EditAction::make()]);
    }
}
