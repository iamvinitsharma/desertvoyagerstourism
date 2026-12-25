<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected static string|UnitEnum|null $navigationGroup = 'Settings';
    protected static ?string $navigationLabel = 'Site settings';
    protected static ?string $title = 'Site settings';
    protected string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(SiteSetting::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Contact details')->description('Shown in the header, footer and contact buttons.')->columns(2)->schema([
                TextInput::make('company_name')->required(),
                TextInput::make('phone')->tel()->placeholder('+971 55 948 3631'),
                TextInput::make('phone_2')->label('Second phone')->tel()->placeholder('+971 50 642 4626'),
                TextInput::make('whatsapp')->label('WhatsApp number')->tel()->placeholder('971585721121')
                    ->helperText('Digits only, with country code.'),
                TextInput::make('email')->email(),
                TextInput::make('hours')->placeholder('Daily 10:00 am – 10:00 pm'),
                TextInput::make('address')->columnSpanFull(),
                TextInput::make('po_box')->label('P.O. Box'),
                TextInput::make('trade_licence')->label('Trade licence no.'),
                TextInput::make('payment_methods')->label('Payment methods (footer)')->columnSpanFull()
                    ->placeholder('Cash · Card via payment link · Bank transfer'),
            ]),
            Section::make('Homepage sections')->description('Switch sections on or off. The homepage closes the gap automatically.')->columns(3)->schema(
                collect(SiteSetting::SECTIONS)->map(fn ($label, $key) => Toggle::make("homepage_sections.{$key}")->label($label)->default(true))->values()->all()
            ),
            Section::make('Social media')->columns(3)->schema([
                TextInput::make('facebook')->url()->prefixIcon('heroicon-o-globe-alt'),
                TextInput::make('instagram')->url()->prefixIcon('heroicon-o-camera'),
                TextInput::make('youtube')->url()->prefixIcon('heroicon-o-play'),
            ]),
            Section::make('Reviews & award')->description('Only genuine figures. Leave the rating empty to hide it.')->columns(3)->schema([
                TextInput::make('tripadvisor_url')->label('Tripadvisor profile')->url()->columnSpan(2),
                TextInput::make('google_reviews_url')->label('Google reviews / Maps link')->url(),
                TextInput::make('award_name')->placeholder("Travellers' Choice"),
                TextInput::make('award_year')->numeric()->placeholder('2026'),
                TextInput::make('award_url')->label('Award link')->url(),
                FileUpload::make('award_badge')->label('Award badge image (e.g. Travellers\' Choice)')->image()->disk('public')->directory('media')
                    ->helperText('Upload the official badge from Tripadvisor. It replaces the default award card.')->columnSpanFull(),
                TextInput::make('rating_average')->label('Average rating')->numeric()->step(0.1)->maxValue(5),
                TextInput::make('rating_total')->label('Total reviews')->numeric(),
            ]),
            Section::make('Booking text')->description('Shown in every booking panel and in the request email.')->schema([
                Textarea::make('booking_note')->label('Text under the main booking button')->rows(3)
                    ->placeholder(SiteSetting::DEFAULT_BOOKING_NOTE),
                TagsInput::make('booking_points')->label('Reassurance points')->placeholder('Add a point')
                    ->helperText('Leave empty for: ' . implode(' · ', SiteSetting::DEFAULT_BOOKING_POINTS)),
            ]),
            Section::make('Google tracking')->columns(2)->schema([
                TextInput::make('ga4_id')->label('Google Analytics 4 ID')->placeholder('G-XXXXXXXXXX')
                    ->helperText('Tracks visits plus booking-request and WhatsApp-click conversions.'),
                TextInput::make('gsc_verification')->label('Search Console verification code')->placeholder('Content of the google-site-verification meta tag'),
            ]),
            Section::make('Notifications')->schema([
                TextInput::make('notification_email')->label('Send new bookings to')->email()
                    ->helperText('New booking requests are emailed here.'),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = collect($this->form->getState())->except(['id', 'created_at', 'updated_at'])->all();
        SiteSetting::current()->update($data);
        Notification::make()->success()->title('Settings saved')->send();
    }
}
