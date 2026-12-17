<?php

namespace App\Filament\Resources\TransportServices;

use App\Models\TransportService;
use App\Filament\Resources\TransportServices\Pages\CreateTransportService;
use App\Filament\Resources\TransportServices\Pages\EditTransportService;
use App\Filament\Resources\TransportServices\Pages\ListTransportServices;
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

class TransportServiceResource extends Resource
{
    protected static ?string $model = TransportService::class;
    protected static ?string $slug = 'transport-services';
    protected static ?string $modelLabel = 'transport service';
    protected static ?string $navigationLabel = 'Transport services';
    protected static ?string $recordTitleAttribute = 'title';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;
    protected static string|UnitEnum|null $navigationGroup = 'Transportation';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('title')->required()->live(onBlur: true)->afterStateUpdated(function (Set $set, ?string $state, string $operation) { if ($operation === 'create') $set('slug', Str::slug((string) $state)); }),
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                TextInput::make('summary')->maxLength(300)->columnSpanFull(),
                Textarea::make('description')->rows(4)->columnSpanFull(),
                Select::make('pricing')->options(['route' => 'Route & vehicle price', 'hourly' => 'Hourly / half-day / full-day', 'quote' => 'Request a quote'])->default('route')->required(),
                Select::make('icon')->options(['transport' => 'Car', 'layover' => 'Plane', 'clock' => 'Clock', 'award' => 'Award', 'users' => 'Group', 'landmark' => 'Landmark', 'water' => 'Ship'])->default('transport'),
                FileUpload::make('image')->image()->disk('public')->directory('transport')->maxSize(5120),
                Toggle::make('is_active')->label('Show on website')->default(true)->helperText('Off = future activation.'),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')->weight('semibold')->searchable()->description(fn ($record) => $record->summary)->wrap(),
                TextColumn::make('pricing')->badge()->color('gray'),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTransportServices::route('/'), 'create' => CreateTransportService::route('/create'), 'edit' => EditTransportService::route('/{record}/edit')];
    }
}
