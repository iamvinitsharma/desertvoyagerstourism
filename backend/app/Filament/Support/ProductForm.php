<?php

namespace App\Filament\Support;

use Filament\Forms\Components\CheckboxList;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/** Shared create/edit form for tours and tickets (same `products` table). */
class ProductForm
{
    public const FEATURE_ICONS = [
        'car' => 'Car / pickup', 'sun' => 'Sun', 'mountain' => 'Dunes', 'users' => 'Group', 'clock' => 'Time',
        'landmark' => 'Landmark', 'shield' => 'Safety', 'zap' => 'Instant', 'ticket' => 'Ticket',
        'calendar' => 'Calendar', 'ferris' => 'Theme park', 'waves' => 'Water', 'star' => 'Star',
    ];

    public const STOP_KINDS = [
        'pickup' => 'Hotel pickup', 'guided' => 'Guided visit', 'visit' => 'Visit', 'photo' => 'Photo stop',
        'drive' => 'Drive past', 'scenic' => 'Scenic drive', 'free' => 'Free time', 'dropoff' => 'Hotel drop-off',
    ];

    public static function configure(Schema $schema, string $type): Schema
    {
        $isTour = $type === 'tour';
        $method = fn (string ...$m) => fn (Get $get) => in_array($get('pricing_method'), $m, true);
        $list = fn (string $name, string $label, string $placeholder) => Repeater::make($name)
            ->label($label)
            ->simple(TextInput::make('value')->required()->placeholder($placeholder))
            ->defaultItems(0)->reorderable()->addActionLabel('Add line');

        return $schema->components([
            Tabs::make('product')->persistTabInQueryString()->columnSpanFull()->tabs([

                Tab::make('Basics')->icon('heroicon-o-information-circle')->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('title')->required()->maxLength(160)->columnSpanFull()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation) {
                                if ($operation === 'create') $set('slug', Str::slug((string) $state));
                            }),
                        TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(180)
                            ->prefix($isTour ? '/tours/' : '/tickets/')->helperText('Web address (URL) of this page.'),
                        Select::make('category_id')->label('Main category')
                            ->options(fn () => self::categoryOptions())->searchable()->required()
                            ->helperText('Used for the breadcrumb and “related experiences”.'),
                        Select::make('categories')->label('Also show in categories')->relationship('categories', 'name')
                            ->multiple()->preload()->searchable()->columnSpanFull()
                            ->helperText('One product can appear in several categories without a duplicate page. The main category is added automatically.'),
                        TextInput::make('location')->placeholder('Abu Dhabi'),
                        TextInput::make('duration')->placeholder($isTour ? '6 hours' : 'Flexible'),
                        TextInput::make('timing')->label('Departure / timing')->placeholder('3:00 pm – 9:00 pm'),
                        Select::make('tour_style')->label('Private or shared')->options(Product::STYLES)->default($isTour ? 'small-group' : 'self-guided'),
                        Select::make('booking_form')->label('Booking form')->options($isTour ? array_diff_key(Product::FORMS, ['ticket' => 1]) : ['ticket' => Product::FORMS['ticket']])
                            ->default($isTour ? 'standard' : 'ticket')->required(),
                    ]),
                    Section::make('Visibility')->columns(4)->schema([
                        Toggle::make('is_active')->label('Published')->default(true)->helperText('Off = hidden from the website.'),
                        Toggle::make('is_featured')->label('Featured on homepage')->live(),
                        TextInput::make('featured_order')->label('Featured position')->numeric()->default(0)
                            ->helperText('1 = first on the homepage.')->visible(fn (Get $get) => $get('is_featured')),
                        Toggle::make('hotel_pickup')->label('Hotel pickup')->default($isTour),
                        TextInput::make('sort_order')->numeric()->default(0)->label('Sort order in lists'),
                    ]),
                    Section::make('Photos & videos')->columns(2)->schema([
                        FileUpload::make('cover_image')->label('Cover image')->image()->disk('public')
                            ->directory('products')->imageEditor()->maxSize(5120)
                            ->helperText('Shown on cards. Landscape, at least 1200×900. Original photos preferred.'),
                        TextInput::make('cover_image_alt')->label('Cover image ALT text')->placeholder('Sheikh Zayed Grand Mosque courtyard at sunset'),
                        FileUpload::make('gallery')->image()->multiple()->reorderable()->appendFiles()->columnSpanFull()
                            ->disk('public')->directory('products')->panelLayout('grid')->maxFiles(16)->maxSize(5120),
                        Repeater::make('gallery_alt')->label('Gallery ALT text (in the same order as the photos)')->columnSpanFull()
                            ->simple(TextInput::make('value')->placeholder('Describe the photo'))->defaultItems(0)->reorderable(),
                    ]),
                ]),

                Tab::make('Pricing & booking')->icon('heroicon-o-banknotes')->schema([
                    Section::make('Pricing method')->columns(2)->schema([
                        Select::make('pricing_method')->options(Product::PRICING)->required()->live()
                            ->default($isTour ? 'per_person' : 'per_ticket')
                            ->helperText('Private tours: per vehicle / group, with no per-person charge added.'),
                        TextInput::make('price')->label(fn (Get $get) => match ($get('pricing_method')) {
                            'per_group' => 'Starting price (lowest group price)', 'duration' => 'Starting price (shortest package)',
                            'per_ticket' => 'Adult ticket (entry only)', default => 'Adult price',
                        })->numeric()->prefix('AED')->default(0)
                            ->helperText('Shown as “From AED …”. 0 = “Price on request”.')
                            ->hidden($method('on_request')),
                        TextInput::make('child_price')->label('Child (3–11)')->numeric()->prefix('AED')->visible($method('per_person', 'per_ticket')),
                        TextInput::make('infant_price')->label('Infant (under 3)')->numeric()->prefix('AED')->default(0)->visible($method('per_person', 'per_ticket')),
                        TextInput::make('vat_percent')->label('VAT')->numeric()->suffix('%')->minValue(0)->maxValue(100)->placeholder('Prices already include VAT')
                            ->helperText('Enter prices before VAT and set 5 here: the website shows VAT-inclusive prices with a VAT line in the booking summary.'),
                    ]),
                    Section::make('Vehicle / group prices')->description('Fixed price for the whole group. Guests choose the vehicle that fits their group.')
                        ->visible($method('per_group'))->schema([
                            Repeater::make('group_prices')->hiddenLabel()->columns(4)->defaultItems(0)->reorderable()->addActionLabel('Add vehicle / group size')
                                // Rows left completely empty are dropped on save
                                ->mutateDehydratedStateUsing(fn ($state) => array_values(array_filter($state ?? [], fn ($r) => collect($r)->filter(fn ($v) => filled($v))->isNotEmpty())))
                                ->schema([
                                    TextInput::make('label')->label('Label (optional)')->columnSpan(2)->placeholder('Kia Carnival · up to 6 guests'),
                                    TextInput::make('max_pax')->label('Max guests (optional)')->numeric()->minValue(1)->placeholder('No limit'),
                                    TextInput::make('price')->numeric()->prefix('AED')->placeholder('Empty = on request'),
                                    TextInput::make('vehicle')->label('Vehicle (optional)')->columnSpanFull(),
                                ]),
                        ]),
                    Section::make('Duration packages')->description('E.g. 4, 6 and 10-hour layover tours. Switch off a package to hide it.')
                        ->visible($method('duration'))->schema([
                            Repeater::make('package_options')->hiddenLabel()->columns(5)->defaultItems(0)->reorderable()->addActionLabel('Add package')
                                ->schema([
                                    TextInput::make('key')->required()->placeholder('6h'),
                                    TextInput::make('label')->required()->columnSpan(2),
                                    TextInput::make('hours')->numeric(),
                                    TextInput::make('price')->numeric()->prefix('AED')->placeholder('On request'),
                                    Toggle::make('enabled')->default(true),
                                ]),
                        ]),
                    Section::make('Ticket options')->description('Entry only / with shared transfers / with private transfers. Enable or disable each one.')
                        ->visible(! $isTour)->schema([
                            Repeater::make('ticket_options')->hiddenLabel()->columns(6)->defaultItems(0)->reorderable()->addActionLabel('Add option')
                                ->schema([
                                    TextInput::make('key')->required()->placeholder('shared'),
                                    TextInput::make('label')->required()->columnSpan(2),
                                    TextInput::make('adult')->numeric()->prefix('AED'),
                                    TextInput::make('child')->numeric()->prefix('AED'),
                                    Toggle::make('enabled')->default(true),
                                    TextInput::make('infant')->numeric()->prefix('AED')->default(0),
                                ]),
                        ]),
                    Section::make('Optional extras')->description('Add-ons guests can tick, e.g. attraction tickets, quad bike, upgrades.')->schema([
                        Repeater::make('addons')->hiddenLabel()->columns(5)->defaultItems(0)->addActionLabel('Add extra')
                            ->schema([
                                TextInput::make('key')->required()->label('Code')->placeholder('quad'),
                                TextInput::make('label')->required()->columnSpan(2)->placeholder('Quad bike (30 min)'),
                                TextInput::make('price')->numeric()->required()->prefix('AED'),
                                Select::make('per')->options(['person' => 'Per person', 'booking' => 'Per booking'])->default('person')->required(),
                                TextInput::make('sub')->label('Note')->columnSpanFull()->placeholder('Per rider'),
                            ]),
                    ]),
                    Section::make('Seasonal & date-wise pricing')->description('Override the starting price for a date range (summer, festive season…).')->collapsible()->schema([
                        Repeater::make('priceRules')->relationship()->hiddenLabel()->columns(6)->defaultItems(0)->addActionLabel('Add seasonal price')
                            ->schema([
                                TextInput::make('name')->required()->columnSpan(2)->placeholder('Summer season'),
                                DatePicker::make('starts_on')->required()->native(false),
                                DatePicker::make('ends_on')->required()->native(false),
                                Select::make('adjustment')->options(['fixed' => 'New price (AED)', 'percent' => '± percent'])->default('fixed')->required(),
                                TextInput::make('value')->numeric()->required(),
                                Toggle::make('is_active')->default(true),
                            ]),
                    ]),
                    Section::make('Time slots')->description('Times guests choose from. Sold-out slots are set in Availability.')->schema([
                        TagsInput::make('time_slots')->hiddenLabel()->placeholder('Add a time, e.g. 10:00')->reorderable(),
                    ]),
                    Section::make('Booking rules')->columns(3)->schema([
                        TextInput::make('min_notice_days')->label('Book at least (days ahead)')->numeric()->default($isTour ? 1 : 0),
                        TextInput::make('cutoff_hours')->label('Booking cut-off (hours before)')->numeric()->default(24),
                        CheckboxList::make('closed_weekdays')->label('Closed every week on')->options(Product::WEEKDAYS)->columns(4)->columnSpanFull()
                            ->helperText('Those days cannot be chosen on the website (e.g. Louvre Abu Dhabi closes on Mondays). Single dates: use Availability.'),
                        TextInput::make('daily_capacity')->label('Daily capacity')->numeric()->placeholder('Unlimited'),
                        TextInput::make('min_pax')->label('Minimum guests')->numeric()->default(1),
                        TextInput::make('max_pax')->label('Maximum guests')->numeric()->placeholder('No limit'),
                        TextInput::make('min_departure_pax')->label('Minimum guests for departure')->numeric()->placeholder('None')
                            ->helperText('Smaller requests (e.g. solo travellers) are still accepted, but marked "subject to minimum departure".'),
                    ]),
                    Section::make('Booking & payment options')->description('Switch on the ways guests can book this product. The main option sets the main button.')->columns(2)->schema([
                        CheckboxList::make('booking_options')->label('Options shown to guests')->options(Product::CONFIRMATION)
                            ->default(['request', 'whatsapp'])->columns(2)->required()->live()->columnSpanFull(),
                        Select::make('confirmation_method')->label('Main option (main button)')->required()->default('request')
                            ->options(fn (Get $get) => collect(Product::CONFIRMATION)->only($get('booking_options') ?: array_keys(Product::CONFIRMATION))->all()),
                        Toggle::make('payment_link_on_request')->label('Guests can ask for a secure payment link')->default(true)->inline(false),
                        Select::make('deposit_type')->label('Deposit')->options(Product::DEPOSIT_TYPES)->placeholder('No deposit')->live()
                            ->visible(fn (Get $get) => in_array('deposit', $get('booking_options') ?? [], true)),
                        TextInput::make('deposit_value')->label('Deposit amount')->numeric()->minValue(0)
                            ->suffix(fn (Get $get) => $get('deposit_type') === 'percent' ? '%' : 'AED')
                            ->visible(fn (Get $get) => in_array('deposit', $get('booking_options') ?? [], true) && $get('deposit_type')),
                        TextInput::make('payment_deadline')->label('Payment deadline')->placeholder('Full payment 48 hours before the tour')
                            ->helperText('Shown on the product page and in emails.'),
                        TextInput::make('free_cancellation_hours')->label('Free cancellation up to (hours before)')->numeric()->minValue(0)
                            ->placeholder('Leave empty if not cancellable')->helperText('Shown on product cards, e.g. "Free cancellation (24h)". Full policy text: Pickup & policies tab.'),
                    ]),
                ]),

                Tab::make('Content')->icon('heroicon-o-document-text')->schema([
                    Section::make()->schema([
                        Textarea::make('overview')->label('Tour overview')->rows(6),
                        TagsInput::make('highlights')->label('Key highlights')->placeholder('Add a highlight'),
                        Repeater::make('features')->label('Feature icons')->columns(2)->defaultItems(0)->grid(2)
                            ->addActionLabel('Add feature')->schema([
                                Select::make('icon')->options(self::FEATURE_ICONS)->required(),
                                TextInput::make('label')->required(),
                            ]),
                    ]),
                    Grid::make(2)->schema([
                        Section::make('Inclusions')->schema([$list('inclusions', 'Included', 'Hotel pickup in a 4x4')]),
                        Section::make('Exclusions')->schema([$list('exclusions', 'Excluded', 'Tips and personal expenses')]),
                    ]),
                    Section::make('Itinerary – individual stops')->description('Mark each stop as a guided visit, photo stop, drive past, scenic drive or free time (several allowed, e.g. Visit + Free time).')->schema([
                        Repeater::make('itinerary')->hiddenLabel()->columns(4)->defaultItems(0)->reorderable()
                            ->itemLabel(fn (array $state) => $state['title'] ?? null)->collapsible()
                            ->addActionLabel('Add stop')->schema([
                                Select::make('kinds')->label('Type')->options(self::STOP_KINDS)->multiple()->required()
                                    ->afterStateHydrated(fn (Select $component, $state, Get $get) => $state ? null : $component->state(array_values(array_filter([$get('kind') ?: 'guided'])))),
                                TextInput::make('time')->placeholder('3:00 pm'),
                                TextInput::make('title')->required()->columnSpan(2),
                                Textarea::make('text')->rows(3)->columnSpanFull(),
                            ]),
                        Textarea::make('itinerary_note')->label('Note under the itinerary')->rows(2)
                            ->placeholder('The itinerary sequence may change depending on traffic and opening hours.'),
                    ]),
                ]),

                Tab::make('Pickup & policies')->icon('heroicon-o-map-pin')->schema([
                    Section::make('Pickup & drop-off')->columns(2)->schema([
                        TextInput::make('pickup_areas')->placeholder('Hotels in Abu Dhabi city, Yas & Saadiyat'),
                        TextInput::make('pickup_time')->placeholder('Confirmed on WhatsApp the day before'),
                        Textarea::make('pickup_note')->label('Pickup notes')->rows(3)->columnSpanFull()
                            ->placeholder("Pickup from Dubai and other emirates is not included.\nTransit passengers can book our Airport Layover Tour."),
                    ]),
                    Section::make('Details')->columns(2)->schema([
                        TextInput::make('group_type')->placeholder($isTour ? 'Private / small group' : 'Self-guided entry'),
                        TextInput::make('languages')->placeholder('English, Arabic'),
                        Textarea::make('dress_code')->rows(3)->columnSpanFull()->placeholder('Modest clothing covering arms and legs…'),
                    ]),
                    Grid::make(2)->schema([
                        Section::make('Important guest information')->schema([$list('good_to_know', 'Notes', 'Carry your passport')]),
                        Section::make('Cancellation policy')->schema([$list('cancellation', 'Policy lines', 'Free cancellation up to 24 hours before')]),
                    ]),
                ]),

                Tab::make('Related')->icon('heroicon-o-squares-2x2')->schema([
                    Select::make('related_products')->label('Related experiences (in this order)')->multiple()
                        ->options(fn () => Product::orderBy('title')->pluck('title', 'slug')->all())->searchable()
                        ->helperText('Leave empty to show experiences from the same category.'),
                ]),

                Tab::make('FAQ')->icon('heroicon-o-question-mark-circle')->schema([
                    Repeater::make('faqs')->hiddenLabel()->defaultItems(0)->reorderable()->addActionLabel('Add question')
                        ->itemLabel(fn (array $state): ?string => $state['q'] ?? null)->collapsible()
                        ->schema([
                            TextInput::make('q')->label('Question')->required(),
                            Textarea::make('a')->label('Answer')->rows(3)->required(),
                        ]),
                ]),

                Tab::make('Team notes')->icon('heroicon-o-lock-closed')->schema([
                    Textarea::make('internal_notes')->label('Internal notes (never shown on the website)')->rows(8)
                        ->helperText('Checks to complete before publishing: prices to confirm, supplier terms, photo brief…'),
                ]),

                Tab::make('SEO & reviews')->icon('heroicon-o-magnifying-glass')->schema([
                    Section::make('Search engines')->schema([
                        TextInput::make('seo_title')->label('SEO title')->maxLength(70)->helperText('Leave empty to use the title.'),
                        Textarea::make('seo_description')->label('SEO description')->rows(2)->maxLength(320),
                    ]),
                    Section::make('Verified rating')->description('Only enter genuine figures from Tripadvisor / Google. Leave empty to hide the rating.')->columns(2)->schema([
                        TextInput::make('rating')->numeric()->minValue(0)->maxValue(5)->step(0.1),
                        TextInput::make('reviews_count')->label('Number of verified reviews')->numeric()->default(0),
                    ]),
                ]),
            ]),
        ]);
    }

    /** "Parent › Child" labels so subcategories are easy to pick. */
    public static function categoryOptions(): array
    {
        return Category::with('parent')->orderBy('parent_id')->orderBy('sort_order')->get()
            ->mapWithKeys(fn ($c) => [$c->id => ($c->parent ? $c->parent->name . ' › ' : '') . $c->name . ($c->is_active ? '' : ' (hidden)')])
            ->all();
    }
}
