<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public const ICONS = [
        'city-tours' => 'City skyline', 'desert-safari' => '4x4 on dunes', 'transport' => 'Car / fleet',
        'tickets' => 'Ticket', 'theme-parks' => 'Ferris wheel', 'layover' => 'Plane', 'water' => 'Dhow boat',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->required()->live(onBlur: true)
                    ->afterStateUpdated(function (Set $set, ?string $state, string $operation) {
                        if ($operation === 'create') $set('slug', Str::slug((string) $state));
                    }),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->prefix('/category/'),
                Select::make('parent_id')->label('Parent category')
                    ->options(fn (?Category $record) => Category::whereNull('parent_id')->when($record, fn ($q) => $q->where('id', '!=', $record->id))->orderBy('sort_order')->pluck('name', 'id'))
                    ->placeholder('None – this is a main category')->helperText('Pick a parent to make this a subcategory.'),
                TextInput::make('link_url')->label('Card opens (optional)')->placeholder('/transportation')
                    ->helperText('Leave empty to open the category page.'),
                TextInput::make('blurb')->label('Short line on the card')->placeholder('Abu Dhabi, Dubai & Al Ain with local experts')->columnSpanFull(),
                Textarea::make('description')->label('Intro on the category page')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Card image')->columns(2)->columnSpanFull()->schema([
                FileUpload::make('image')->image()->disk('public')->directory('categories')->imageEditor()->maxSize(5120),
                TextInput::make('image_alt')->label('Image ALT text'),
                Select::make('icon')->options(self::ICONS)->default('city-tours')->helperText('Shown when there is no image.'),
                ColorPicker::make('color')->label('Accent colour'),
            ]),
            Section::make('Visibility')->columns(3)->columnSpanFull()->schema([
                Toggle::make('is_active')->label('Show on website')->default(true)->inline(false)
                    ->helperText('Off hides the category and the homepage adjusts automatically.'),
                Toggle::make('show_in_menu')->label('Show in menu')->default(true)->inline(false),
                TextInput::make('sort_order')->numeric()->default(0),
            ]),
            Section::make('SEO')->columns(2)->columnSpanFull()->collapsed()->schema([
                TextInput::make('seo_title')->maxLength(70),
                Textarea::make('seo_description')->rows(2)->maxLength(320),
            ]),
        ]);
    }
}
