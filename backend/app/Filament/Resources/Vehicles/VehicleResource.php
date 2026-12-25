<?php

namespace App\Filament\Resources\Vehicles;

use App\Models\Vehicle;
use App\Filament\Resources\Vehicles\Pages\CreateVehicle;
use App\Filament\Resources\Vehicles\Pages\EditVehicle;
use App\Filament\Resources\Vehicles\Pages\ListVehicles;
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

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;
    protected static ?string $slug = 'fleet';
    protected static ?string $modelLabel = 'vehicle';
    protected static ?string $navigationLabel = 'Fleet (vehicles)';
    protected static ?string $recordTitleAttribute = 'name';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;
    protected static string|UnitEnum|null $navigationGroup = 'Transportation';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextInput::make('name')->required()->columnSpan(2)->live(onBlur: true)->afterStateUpdated(function (Set $set, ?string $state, string $operation) { if ($operation === 'create') $set('slug', Str::slug((string) $state)); }),
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                TextInput::make('vehicle_class')->label('Class')->placeholder('Luxury van'),
                TextInput::make('seats')->label('Passengers')->numeric(),
                TextInput::make('luggage')->label('Suitcases')->numeric(),
                Textarea::make('description')->rows(3)->columnSpanFull(),
                TagsInput::make('features')->placeholder('Leather seats')->columnSpanFull(),
                Select::make('services')->label('Available services')->multiple()->options(fn () => \App\Models\TransportService::orderBy('sort_order')->pluck('title', 'slug'))->columnSpanFull(),
            ]),
            Section::make('Photographs')->description('Original exterior and interior photos of your vehicle.')->columns(2)->columnSpanFull()->schema([
                FileUpload::make('exterior_images')->label('Exterior')->image()->multiple()->reorderable()->appendFiles()->disk('public')->directory('fleet')->panelLayout('grid')->maxSize(5120),
                FileUpload::make('interior_images')->label('Interior')->image()->multiple()->reorderable()->appendFiles()->disk('public')->directory('fleet')->panelLayout('grid')->maxSize(5120),
            ]),
            Section::make('Chauffeur rates (AED)')->description('Leave empty to show “Request a quote”. One-way route prices are under Routes & prices.')->columns(3)->columnSpanFull()->schema([
                TextInput::make('hourly_rate')->label('Per hour')->numeric()->prefix('AED'),
                TextInput::make('half_day_rate')->label('Half day (5 h)')->numeric()->prefix('AED'),
                TextInput::make('full_day_rate')->label('Full day (10 h) Abu Dhabi')->numeric()->prefix('AED'),
                TextInput::make('full_day_dubai_rate')->label('Full day (10 h) Dubai')->numeric()->prefix('AED'),
                TextInput::make('extra_hour_rate')->label('Extra hour')->numeric()->prefix('AED'),
            ]),
            Section::make()->columns(2)->columnSpanFull()->schema([
                Toggle::make('is_active')->label('Show on website')->default(true),
                TextInput::make('sort_order')->numeric()->default(0),
                TextInput::make('seo_title')->maxLength(70),
                TextInput::make('seo_description')->maxLength(320),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                ImageColumn::make('exterior_images')->label('')->disk('public')->imageSize(48)->limit(1),
                TextColumn::make('name')->weight('semibold')->searchable()->description(fn ($record) => $record->vehicle_class),
                TextColumn::make('seats')->label('Pax')->suffix(' seats'),
                TextColumn::make('luggage')->label('Bags'),
                TextColumn::make('hourly_rate')->label('Hourly')->money('AED')->placeholder('Quote'),
                ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->recordActions([EditAction::make(), ReplicateAction::make()->label('Duplicate')->beforeReplicaSaved(function ($replica) { $replica->name .= ' (copy)'; $replica->slug .= '-' . Str::lower(Str::random(4)); $replica->is_active = false; })]);
    }

    public static function getPages(): array
    {
        return ['index' => ListVehicles::route('/'), 'create' => CreateVehicle::route('/create'), 'edit' => EditVehicle::route('/{record}/edit')];
    }
}
