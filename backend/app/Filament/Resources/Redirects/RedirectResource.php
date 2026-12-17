<?php

namespace App\Filament\Resources\Redirects;

use App\Models\Redirect;
use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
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

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;
    protected static ?string $slug = 'redirects';
    protected static ?string $modelLabel = 'redirect';
    protected static ?string $navigationLabel = 'Redirects (old URLs)';
    protected static ?string $recordTitleAttribute = 'from_path';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;
    protected static string|UnitEnum|null $navigationGroup = 'Website';
    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextInput::make('from_path')->label('Old URL path')->required()->unique(ignoreRecord: true)->placeholder('/tour/half-day-desert-safari/')
                    ->dehydrateStateUsing(fn ($state) => '/' . trim(parse_url($state, PHP_URL_PATH) ?: $state, '/')),
                TextInput::make('to_path')->label('New URL')->required()->placeholder('/tours/abu-dhabi-evening-desert-safari'),
                Select::make('status_code')->options([301 => '301 permanent', 302 => '302 temporary'])->default(301),
                Toggle::make('is_active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->label('Old URL')->searchable()->fontFamily('mono'),
                TextColumn::make('to_path')->label('Goes to')->searchable()->fontFamily('mono'),
                TextColumn::make('status_code')->badge(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRedirects::route('/'), 'create' => CreateRedirect::route('/create'), 'edit' => EditRedirect::route('/{record}/edit')];
    }
}
