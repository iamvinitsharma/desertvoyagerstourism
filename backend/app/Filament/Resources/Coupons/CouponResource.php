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
    protected static ?string $navigationLabel = 'Coupon codes';
    protected static ?string $recordTitleAttribute = 'code';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;
    protected static string|UnitEnum|null $navigationGroup = 'Bookings';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Code & discount')->columns(3)->columnSpanFull()->schema([
                TextInput::make('code')->label('Coupon code')->required()->unique(ignoreRecord: true)->maxLength(40)
                    ->dehydrateStateUsing(fn ($state) => strtoupper(preg_replace('/\s+/', '', (string) $state)))
                    ->placeholder('WINTER10')->helperText('What the guest types in the booking form. Not case-sensitive.'),
                Select::make('type')->label('Discount type')->options(['percent' => 'Percent off (%)', 'fixed' => 'Fixed amount off (AED)'])->default('percent')->required()->live(),
                TextInput::make('value')->label('Discount')->numeric()->minValue(0.01)->required()
                    ->prefix(fn ($get) => $get('type') === 'fixed' ? 'AED' : null)->suffix(fn ($get) => $get('type') === 'fixed' ? null : '%')
                    ->maxValue(fn ($get) => $get('type') === 'fixed' ? null : 100),
                TextInput::make('description')->label('Note shown to the guest')->columnSpanFull()->placeholder('Winter offer for returning guests'),
                Toggle::make('is_active')->label('Active')->default(true)->helperText('Switch off to stop the code working straight away.'),
            ]),
            Section::make('Limits (optional)')->columns(3)->columnSpanFull()->schema([
                DatePicker::make('starts_on')->label('Valid from')->native(false)->displayFormat('d M Y'),
                DatePicker::make('ends_on')->label('Valid until')->native(false)->displayFormat('d M Y')->afterOrEqual('starts_on'),
                TextInput::make('min_total')->label('Minimum booking value')->numeric()->prefix('AED')->placeholder('No minimum'),
                TextInput::make('max_uses')->label('Maximum uses')->numeric()->integer()->minValue(1)->placeholder('Unlimited'),
                TextInput::make('used_count')->label('Used so far')->numeric()->default(0)->disabled()->dehydrated(false),
                Select::make('product_ids')->label('Only for these tours / tickets')->multiple()->searchable()
                    ->options(fn () => \App\Models\Product::orderBy('title')->pluck('title', 'id'))
                    ->placeholder('All tours, tickets and transfers')->columnSpanFull()
                    ->helperText('Leave empty to allow the code on everything.'),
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
                TextColumn::make('description')->label('Note')->limit(40)->placeholder('—')->toggleable(),
                TextColumn::make('product_ids')->label('Applies to')->state(fn ($record) => $record->product_ids ? count($record->product_ids) . ' experience(s)' : 'Everything'),
                TextColumn::make('ends_on')->label('Valid until')->date('d M Y')->placeholder('No end')
                    ->color(fn ($record) => $record->ends_on && today()->gt($record->ends_on) ? 'danger' : null)
                    ->description(fn ($record) => $record->ends_on && today()->gt($record->ends_on) ? 'Expired' : null),
                TextColumn::make('used_count')->label('Used')->formatStateUsing(fn ($state, $record) => $state . ($record->max_uses ? ' / ' . $record->max_uses : '')),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make(), \Filament\Actions\DeleteAction::make()])
            ->emptyStateHeading('No coupon codes yet')->emptyStateDescription('Create a code, then guests can enter it in any booking or transfer form.');
    }

    public static function getPages(): array
    {
        return ['index' => ListCoupons::route('/'), 'create' => CreateCoupon::route('/create'), 'edit' => EditCoupon::route('/{record}/edit')];
    }
}
