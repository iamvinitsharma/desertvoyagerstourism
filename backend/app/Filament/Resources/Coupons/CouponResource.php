<?php

namespace App\Filament\Resources\Coupons;

use App\Models\Coupon;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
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

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;
    protected static ?string $slug = 'coupons';
    protected static ?string $modelLabel = 'coupon';
    protected static ?string $navigationLabel = 'Discount coupons';
    protected static ?string $recordTitleAttribute = 'code';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;
    protected static string|UnitEnum|null $navigationGroup = 'Marketing';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextInput::make('code')->required()->unique(ignoreRecord: true)->dehydrateStateUsing(fn ($state) => strtoupper(trim($state)))->placeholder('WINTER10'),
                Select::make('type')->options(['percent' => 'Percent off', 'fixed' => 'Fixed AED off'])->default('percent')->required(),
                TextInput::make('value')->numeric()->required(),
                TextInput::make('description')->columnSpanFull()->placeholder('Winter offer for returning guests'),
                DatePicker::make('starts_on')->native(false),
                DatePicker::make('ends_on')->native(false),
                TextInput::make('min_total')->label('Minimum booking')->numeric()->prefix('AED'),
                TextInput::make('max_uses')->numeric()->placeholder('Unlimited'),
                TextInput::make('used_count')->numeric()->default(0)->disabled()->dehydrated(false),
                Toggle::make('is_active')->default(true)->inline(false),
                Select::make('product_ids')->label('Only for these experiences')->multiple()->searchable()
                    ->options(fn () => \App\Models\Product::orderBy('title')->pluck('title', 'id'))->placeholder('All experiences')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->weight('bold')->fontFamily('mono')->copyable()->searchable(),
                TextColumn::make('value')->formatStateUsing(fn ($state, $record) => $record->type === 'percent' ? rtrim(rtrim($state, '0'), '.') . '%' : 'AED ' . number_format($state)),
                TextColumn::make('ends_on')->label('Valid until')->date('d M Y')->placeholder('No end'),
                TextColumn::make('used_count')->label('Used')->formatStateUsing(fn ($state, $record) => $state . ($record->max_uses ? ' / ' . $record->max_uses : '')),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCoupons::route('/'), 'create' => CreateCoupon::route('/create'), 'edit' => EditCoupon::route('/{record}/edit')];
    }
}
