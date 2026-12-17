<?php

namespace App\Filament\Resources\Banners;

use App\Models\Banner;
use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Banners\Pages\EditBanner;
use App\Filament\Resources\Banners\Pages\ListBanners;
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

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;
    protected static ?string $slug = 'homepage-banners';
    protected static ?string $modelLabel = 'banner';
    protected static ?string $navigationLabel = 'Homepage banners';
    protected static ?string $recordTitleAttribute = 'title';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;
    protected static string|UnitEnum|null $navigationGroup = 'Website';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('eyebrow')->label('Small label')->placeholder('Abu Dhabi sightseeing'),
                TextInput::make('title')->required(),
                Textarea::make('subtitle')->rows(2)->columnSpanFull(),
                FileUpload::make('image')->image()->required()->disk('public')->directory('banners')->imageEditor()->maxSize(6144)->helperText('Wide photo, at least 1920×1080.'),
                TextInput::make('image_alt')->label('Image ALT text'),
                TextInput::make('button1_label')->placeholder('Explore Tours'),
                TextInput::make('button1_url')->placeholder('/tours'),
                TextInput::make('button2_label')->placeholder('Plan Your Private Trip'),
                TextInput::make('button2_url')->placeholder('/customised-tours'),
                Toggle::make('is_active')->label('Show')->default(true),
                TextInput::make('sort_order')->numeric()->default(0)->helperText('The first banner is the opening image.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->imageHeight(56),
                TextColumn::make('title')->weight('semibold')->description(fn ($record) => $record->eyebrow)->wrap(),
                ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBanners::route('/'), 'create' => CreateBanner::route('/create'), 'edit' => EditBanner::route('/{record}/edit')];
    }
}
