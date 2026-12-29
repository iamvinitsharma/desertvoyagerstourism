<?php

namespace App\Filament\Resources\Enquiries;

use App\Filament\Resources\Enquiries\Pages\EditEnquiry;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Models\Enquiry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

use function Filament\Support\original_request;

class EnquiryResource extends Resource
{
    protected static ?string $model = Enquiry::class;
    protected static ?string $slug = 'booking-requests';
    protected static ?string $navigationLabel = 'Booking requests';
    protected static ?string $modelLabel = 'booking request';
    protected static ?string $recordTitleAttribute = 'ref';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;
    protected static string|UnitEnum|null $navigationGroup = 'Bookings';
    protected static ?int $navigationSort = 1;

    public static function statusColor(?string $state): string
    {
        return match ($state) {
            'request_received' => 'warning', 'awaiting_payment' => 'info', 'partially_paid' => 'primary',
            'confirmed' => 'success', 'completed' => 'gray', 'cancelled' => 'danger', default => 'gray',
        };
    }

    /** WhatsApp chat link with a friendly prefilled reply. */
    public static function whatsappUrl(Enquiry $r): string
    {
        $phone = preg_replace('/\D+/', '', $r->phone);
        $what = $r->tour_title ?: (Enquiry::KINDS[$r->kind] ?? 'your request');
        $msg = "Hi {$r->customer_name}, thank you for your request ({$r->ref}) for {$what}"
            . ($r->date ? ' on ' . $r->date->format('D, d M Y') : '') . '. ';
        return "https://wa.me/{$phone}?text=" . rawurlencode($msg);
    }

    public const DETAIL_LABELS = [
        'option' => 'Option', 'package' => 'Package', 'vehicle' => 'Vehicle', 'trip' => 'Trip', 'service' => 'Service',
        'pickup' => 'Pickup', 'dropoff' => 'Drop-off', 'pickup_at' => 'Pickup date & time', 'return_at' => 'Return date & time',
        'hours' => 'Hours', 'luggage' => 'Luggage', 'arrival_flight' => 'Arrival flight', 'arrival_time' => 'Arrival time',
        'departure_flight' => 'Departure flight', 'departure_time' => 'Departure time', 'transit_hours' => 'Transit time',
        'nationality' => 'Nationality', 'visa_ok' => 'Can exit the airport', 'flight' => 'Flight', 'interests' => 'Interests',
        'budget' => 'Budget', 'days' => 'Days', 'destinations' => 'Destinations', 'subject' => 'Subject', 'country' => 'Country',
        'confirmation' => 'Booking option', 'payment_link' => 'Wants payment link', 'deposit' => 'Deposit', 'payment_terms' => 'Payment terms', 'vat' => 'VAT', 'departure' => 'Departure',
    ];

    public static function readableDetails(Enquiry $r): array
    {
        return collect($r->details ?? [])->filter(fn ($v) => $v !== null && $v !== '' && $v !== [])
            ->mapWithKeys(fn ($v, $k) => [self::DETAIL_LABELS[$k] ?? ucfirst(str_replace('_', ' ', $k)) => is_array($v) ? implode(', ', $v) : (is_bool($v) ? ($v ? 'Yes' : 'No') : (string) $v)])
            ->all();
    }

    public static function statusActions(): array
    {
        $make = fn (string $status, string $label, string $icon, string $color) => Action::make("mark_{$status}")
            ->label($label)->icon($icon)->color($color)
            ->visible(fn (Enquiry $record) => $record->status !== $status)
            ->action(function (Enquiry $record) use ($status, $label) {
                $record->update(['status' => $status]);
                Notification::make()->success()->title("{$record->ref} marked as " . strtolower(Enquiry::STATUSES[$status]))->send();
            });

        return [
            $make('awaiting_payment', 'Mark awaiting payment', 'heroicon-o-clock', 'info'),
            $make('partially_paid', 'Mark partially paid', 'heroicon-o-banknotes', 'primary'),
            $make('confirmed', 'Confirm booking (emails the guest)', 'heroicon-o-check-badge', 'success'),
            $make('completed', 'Mark completed', 'heroicon-o-flag', 'gray'),
            $make('cancelled', 'Cancel', 'heroicon-o-x-circle', 'danger'),
            Action::make('resend_email')->label('Re-send email to guest')->icon('heroicon-o-envelope')->color('gray')
                ->requiresConfirmation()
                ->modalDescription(fn (Enquiry $r) => $r->status === 'confirmed' ? 'Sends the booking confirmation email again.' : 'Sends the "request received" email again.')
                ->action(function (Enquiry $record) {
                    $type = $record->status === 'confirmed' ? 'confirmed' : 'received';
                    \Illuminate\Support\Facades\Mail::to($record->email)->send(new \App\Mail\BookingMail($record, $type));
                    $record->forceFill([$type === 'confirmed' ? 'confirmed_email_sent_at' : 'request_email_sent_at' => now()])->saveQuietly();
                    Notification::make()->success()->title("Email sent to {$record->email}")->send();
                }),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Booking')->columns(3)->columnSpanFull()->schema([
                Select::make('status')->options(Enquiry::STATUSES)->required(),
                DatePicker::make('date')->label('Date')->native(false),
                TextInput::make('time_slot')->label('Visit time')->placeholder('Tickets only'),
                TextInput::make('pickup_time')->placeholder('3:30 pm from hotel lobby'),
                TextInput::make('adults')->numeric()->minValue(1),
                TextInput::make('children')->numeric()->minValue(0),
                TextInput::make('infants')->numeric()->minValue(0),
                TextInput::make('estimated_total')->numeric()->prefix('AED'),
                TextInput::make('coupon_code')->label('Coupon'),
                TextInput::make('discount')->numeric()->prefix('AED'),
                TextInput::make('hotel')->label('Hotel / pickup location')->columnSpan(2),
            ]),
            Section::make('Payment')->description('Record payments here. A future payment gateway can fill these in automatically.')->columns(3)->columnSpanFull()->schema([
                TextInput::make('amount_due')->label('Amount requested (deposit / full)')->numeric()->prefix('AED'),
                DatePicker::make('payment_due_on')->label('Payment due by')->native(false),
                TextInput::make('amount_paid')->label('Amount received')->numeric()->prefix('AED')->default(0),
                TextInput::make('payment_link')->label('Secure payment link')->url()->columnSpan(2)
                    ->helperText('Included in the confirmation email.'),
                TextInput::make('payment_reference')->label('Payment reference'),
            ]),
            Section::make('Customer')->columns(3)->columnSpanFull()->schema([
                TextInput::make('customer_name')->required(),
                TextInput::make('phone')->required(),
                TextInput::make('email')->email()->required(),
                Textarea::make('notes')->label('Customer notes')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Internal notes')->columnSpanFull()->schema([
                Textarea::make('admin_notes')->hiddenLabel()->rows(3)->placeholder('Only visible to your team'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Booking')->columnSpan(2)->columns(2)->schema([
                    TextEntry::make('kind')->label('Request type')->badge()->formatStateUsing(fn ($state) => Enquiry::KINDS[$state] ?? $state),
                    TextEntry::make('tour_title')->label('Experience / service')->weight('semibold')->placeholder('—'),
                    TextEntry::make('date')->label('Date')->date('l, d F Y')->placeholder('—')->suffix(fn (Enquiry $r) => $r->time_slot ? ' at ' . $r->time_slot : ''),
                    TextEntry::make('guests')->label('Guests'),
                    TextEntry::make('addons')->label('Extras')->placeholder('None')->badge()->color('gray'),
                    TextEntry::make('estimated_total')->label('Estimated total')->weight('bold')
                        ->formatStateUsing(fn ($state) => (float) $state > 0 ? 'AED ' . number_format($state, 2) : 'Price to be quoted')
                        ->helperText(fn (Enquiry $r) => $r->coupon_code ? "Coupon {$r->coupon_code}: −AED " . number_format($r->discount, 2) : null),
                    TextEntry::make('hotel')->label('Hotel / pickup')->placeholder('—'),
                    TextEntry::make('pickup_time')->placeholder('Not set yet'),
                    TextEntry::make('notes')->label('Customer notes')->placeholder('—')->columnSpanFull(),
                    KeyValueEntry::make('details_readable')->label('Request details')->columnSpanFull()
                        ->state(fn (Enquiry $r) => self::readableDetails($r))->visible(fn (Enquiry $r) => ! empty($r->details)),
                ]),
                Section::make('Status')->schema([
                    TextEntry::make('ref')->label('Reference')->copyable()->weight('bold'),
                    TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => Enquiry::STATUSES[$state] ?? $state)
                        ->color(fn ($state) => self::statusColor($state)),
                    TextEntry::make('created_at')->label('Received')->dateTime('d M Y, H:i')->since(),
                    TextEntry::make('payment')->label('Payment')
                        ->state(fn (Enquiry $r) => 'Paid AED ' . number_format((float) $r->amount_paid) . ((float) $r->estimated_total > 0 ? ' of AED ' . number_format((float) $r->estimated_total) : '')
                            . ($r->amount_due ? ' · requested AED ' . number_format((float) $r->amount_due) . ($r->payment_due_on ? ' by ' . $r->payment_due_on->format('d M') : '') : '')),
                    TextEntry::make('emails')->label('Automatic emails')
                        ->state(fn (Enquiry $r) => collect([
                            $r->request_email_sent_at ? 'Request received: ' . $r->request_email_sent_at->format('d M H:i') : 'Request received: not sent',
                            $r->confirmed_email_sent_at ? 'Confirmation: ' . $r->confirmed_email_sent_at->format('d M H:i') : null,
                        ])->filter()->join(' · ')),
                    TextEntry::make('customer_name')->label('Customer')->weight('semibold'),
                    TextEntry::make('phone')->copyable()->url(fn (Enquiry $r) => self::whatsappUrl($r), true)->color('success'),
                    TextEntry::make('email')->copyable()->url(fn (Enquiry $r) => "mailto:{$r->email}"),
                    TextEntry::make('admin_notes')->label('Internal notes')->placeholder('—'),
                ]),
                Section::make('Where this request came from')->columnSpanFull()->columns(4)->collapsible()->schema([
                    TextEntry::make('channel')->label('Source')->badge()->color('info')->placeholder('Not recorded'),
                    TextEntry::make('utm_campaign')->label('Campaign')->placeholder('—')
                        ->helperText(fn (Enquiry $r) => $r->utm_term ? 'Keyword: ' . $r->utm_term : null),
                    TextEntry::make('landing_page')->label('First page visited')->placeholder('—')
                        ->url(fn (Enquiry $r) => $r->landing_page ? self::siteUrl($r->landing_page) : null, true),
                    TextEntry::make('source_page')->label('Form sent from')->placeholder('—')
                        ->url(fn (Enquiry $r) => $r->source_page ? self::siteUrl($r->source_page) : null, true),
                    TextEntry::make('referrer')->label('Came from website')->placeholder('—')->columnSpan(2),
                    TextEntry::make('utm_detail')->label('Tags')->columnSpan(2)->placeholder('—')
                        ->state(fn (Enquiry $r) => collect(['source' => $r->utm_source, 'medium' => $r->utm_medium, 'ad click' => $r->ad_click_id ? strstr($r->ad_click_id, ':', true) : null])
                            ->filter()->map(fn ($v, $k) => "{$k}: {$v}")->join(' · ') ?: null),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('product.category'))
            ->columns([
                TextColumn::make('ref')->label('Ref')->searchable()->copyable()->weight('semibold')->fontFamily('mono'),
                TextColumn::make('tour_title')->label('Request')->wrap()->searchable()->limit(44)->placeholder('—')
                    ->description(fn (Enquiry $r) => $r->kind === 'product' ? (($r->product?->type === 'ticket' ? 'Ticket' : 'Tour') . ($r->product?->category ? ' · ' . $r->product->category->name : '')) : (Enquiry::KINDS[$r->kind] ?? $r->kind)),
                TextColumn::make('date')->label('Date')->date('D, d M')->sortable()->placeholder('—')
                    ->description(fn (Enquiry $r) => $r->time_slot)
                    ->color(fn (Enquiry $r) => $r->date?->isToday() ? 'warning' : null),
                TextColumn::make('guests'),
                TextColumn::make('customer_name')->label('Customer')->searchable(['customer_name', 'phone', 'email'])
                    ->description(fn (Enquiry $r) => $r->phone),
                TextColumn::make('estimated_total')->label('Est. total')->sortable()
                    ->formatStateUsing(fn ($state) => (float) $state > 0 ? 'AED ' . number_format($state) : 'Quote'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Enquiry::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => self::statusColor($state)),
                TextColumn::make('channel')->label('Source')->badge()->color('info')->placeholder('—')->toggleable()
                    ->description(fn (Enquiry $r) => $r->utm_campaign ?: $r->landing_page),
                TextColumn::make('created_at')->label('Received')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Enquiry::STATUSES)->multiple(),
                SelectFilter::make('kind')->label('Request type')->options(Enquiry::KINDS),
                SelectFilter::make('channel')->label('Source')->multiple()
                    ->options(fn () => Enquiry::whereNotNull('channel')->distinct()->orderBy('channel')->pluck('channel', 'channel')->all()),
                SelectFilter::make('utm_campaign')->label('Ad campaign')
                    ->options(fn () => Enquiry::whereNotNull('utm_campaign')->distinct()->orderBy('utm_campaign')->pluck('utm_campaign', 'utm_campaign')->all()),
                SelectFilter::make('category')->label('Category')
                    ->options(fn () => \App\Models\Category::orderBy('sort_order')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->whereHas('product',
                        fn ($p) => $p->where('category_id', $id)->orWhereHas('categories', fn ($c) => $c->whereKey($id)))) ),
                Filter::make('upcoming')->label('Upcoming')->query(fn (Builder $query) => $query->whereDate('date', '>=', today())),
                Filter::make('today')->label('Today')->query(fn (Builder $query) => $query->whereDate('date', today())),
            ])
            ->recordActions([
                Action::make('whatsapp')->label('WhatsApp')->icon('heroicon-o-chat-bubble-oval-left')->color('success')
                    ->url(fn (Enquiry $r) => self::whatsappUrl($r), true),
                ViewAction::make(),
                ActionGroup::make([...self::statusActions(), EditAction::make()]),
            ]);
    }

    /** Request types shown as separate lists under Booking requests (?type=…). */
    public const TYPES = [
        'tours' => ['Tour requests', 'heroicon-o-sun'],
        'tickets' => ['Ticket requests', 'heroicon-o-ticket'],
        'transfers' => ['Transfer requests', 'heroicon-o-truck'],
        'layovers' => ['Layover requests', 'heroicon-o-paper-airplane'],
        'custom' => ['Customised tours', 'heroicon-o-map'],
        'contact' => ['Contact messages', 'heroicon-o-envelope'],
    ];

    public static function scopeType(Builder $query, ?string $type): Builder
    {
        return match ($type) {
            'tours' => $query->where('kind', 'product')->whereHas('product', fn ($p) => $p->where('type', '!=', 'ticket')),
            'tickets' => $query->where('kind', 'product')->whereHas('product', fn ($p) => $p->where('type', 'ticket')),
            'transfers' => $query->where('kind', 'transfer'),
            'layovers' => $query->where('kind', 'layover'),
            'custom' => $query->where('kind', 'custom'),
            'contact' => $query->where('kind', 'contact'),
            default => $query,
        };
    }

    public static function getNavigationItems(): array
    {
        $index = static::getUrl('index');
        $onIndex = fn (): bool => original_request()->routeIs(static::getRouteBaseName() . '.index');
        $type = fn (): ?string => original_request()->query('type');
        $waiting = fn (?string $t) => static::scopeType(Enquiry::where('status', 'request_received'), $t)->count() ?: null;

        $items = [
            NavigationItem::make('Booking requests')->key(static::class)
                ->group(static::getNavigationGroup())->icon(static::getNavigationIcon())->sort(static::getNavigationSort())
                ->activeWhen(fn () => original_request()->routeIs(static::getRouteBaseName() . '.*') && ! array_key_exists((string) $type(), self::TYPES))
                ->badge($waiting(null), 'warning')->badgeTooltip('Booking requests waiting for a reply')
                ->url($index),
        ];
        foreach (self::TYPES as $key => [$label, $icon]) {
            $items[] = NavigationItem::make($label)->key(static::class . '.' . $key)
                ->group(static::getNavigationGroup())->parentItem('Booking requests')->icon($icon)
                ->sort(static::getNavigationSort())
                ->activeWhen(fn () => $onIndex() && $type() === $key)
                ->badge($waiting($key), 'warning')
                ->url($index . '?type=' . $key);
        }
        return $items;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Enquiry::where('status', 'request_received')->count();
        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string { return 'warning'; }
    public static function getNavigationBadgeTooltip(): ?string { return 'Booking requests waiting for a reply'; }

    public static function getPages(): array
    {
        return [
            'index' => ListEnquiries::route('/'),
            'view' => ViewEnquiry::route('/{record}'),
            'edit' => EditEnquiry::route('/{record}/edit'),
        ];
    }

    /** Full website URL for a stored path such as /tours/abc. */
    public static function siteUrl(string $path): string
    {
        return rtrim(config('app.frontend_url'), '/') . '/' . ltrim($path, '/');
    }
}
