<?php

namespace App\Filament\Resources\TransferRoutes;

use App\Models\TransferRoute;
use App\Filament\Resources\TransferRoutes\Pages\CreateTransferRoute;
use App\Filament\Resources\TransferRoutes\Pages\EditTransferRoute;
use App\Filament\Resources\TransferRoutes\Pages\ListTransferRoutes;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class TransferRouteResource extends Resource
{
    protected static ?string $model = TransferRoute::class;
    protected static ?string $slug = 'transfer-routes';
    protected static ?string $modelLabel = 'transfer route';
    protected static ?string $navigationLabel = 'Routes & prices';
    protected static ?string $recordTitleAttribute = 'from_location';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;
    protected static string|UnitEnum|null $navigationGroup = 'Transportation';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextInput::make('from_location')->label('From')->required()->placeholder('Abu Dhabi'),
                TextInput::make('to_location')->label('To')->required()->placeholder('Dubai'),
                TextInput::make('duration')->placeholder('about 1h 30m'),
            ]),
            Section::make('Prices per vehicle (AED)')->description('Vehicles without a price show “Request a quote”.')->columnSpanFull()->schema([
                Repeater::make('prices')->hiddenLabel()->columns(3)->defaultItems(0)->addActionLabel('Add vehicle price')->schema([
                    Select::make('vehicle_id')->label('Vehicle')->options(fn () => \App\Models\Vehicle::orderBy('sort_order')->pluck('name', 'id'))->required(),
                    TextInput::make('one_way')->label('One way')->numeric()->prefix('AED'),
                    TextInput::make('round_trip')->label('Round trip')->numeric()->prefix('AED'),
                ]),
            ]),
            Section::make()->columns(2)->columnSpanFull()->schema([
                Toggle::make('is_active')->label('Show on website')->default(true),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                TextColumn::make('from_location')->label('From')->searchable()->weight('semibold'),
                TextColumn::make('to_location')->label('To')->searchable(),
                TextColumn::make('duration'),
                TextColumn::make('prices')->label('Priced vehicles')->state(fn ($record) => collect($record->prices)->filter(fn ($p) => ! empty($p['one_way']))->count())->badge(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make(), ReplicateAction::make()->label('Duplicate')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTransferRoutes::route('/'), 'create' => CreateTransferRoute::route('/create'), 'edit' => EditTransferRoute::route('/{record}/edit')];
    }
}
