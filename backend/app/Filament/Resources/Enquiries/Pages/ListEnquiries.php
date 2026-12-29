<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class ListEnquiries extends ListRecords
{
    protected static string $resource = EnquiryResource::class;

    /** Which request type this list shows (tours, tickets, transfers…); empty = all. */
    #[Url]
    public ?string $type = null;

    public function getTitle(): string|Htmlable
    {
        return EnquiryResource::TYPES[$this->type][0] ?? 'Booking requests';
    }

    protected function getTableQuery(): Builder
    {
        return EnquiryResource::scopeType(parent::getTableQuery(), $this->type);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->schema([
                    DatePicker::make('from')->label('Received from')->native(false)->default(now()->startOfMonth()),
                    DatePicker::make('to')->label('Received to')->native(false)->default(today()),
                    Select::make('kind')->label('Request type')->options(Enquiry::KINDS)->placeholder('All types'),
                    Select::make('status')->options(Enquiry::STATUSES)->placeholder('All statuses'),
                ])
                ->action(fn (array $data) => $this->exportCsv($data)),
        ];
    }

    /** Booking & customer enquiry report (opens in Excel). */
    public function exportCsv(array $data)
    {
        $rows = Enquiry::query()
            ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($data['kind'] ?? null, fn ($q, $k) => $q->where('kind', $k))
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('created_at')->get();

        $name = 'booking-requests-' . now()->format('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Ref', 'Received', 'Type', 'Status', 'Experience / service', 'Date', 'Time', 'Adults', 'Children', 'Infants',
                'Estimated total (AED)', 'Amount paid (AED)', 'Balance (AED)', 'Coupon', 'Discount (AED)', 'Customer', 'Phone', 'Email', 'Hotel / pickup', 'Customer notes', 'Details', 'Internal notes',
                'Source', 'Campaign', 'Keyword', 'UTM source', 'UTM medium', 'Ad click', 'First page', 'Form page', 'Referrer']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->ref, $r->created_at?->format('Y-m-d H:i'), Enquiry::KINDS[$r->kind] ?? $r->kind, Enquiry::STATUSES[$r->status] ?? $r->status,
                    $r->tour_title, $r->date?->format('Y-m-d'), $r->time_slot, $r->adults, $r->children, $r->infants,
                    $r->estimated_total, $r->amount_paid, $r->balance, $r->coupon_code, $r->discount, $r->customer_name, $r->phone, $r->email, $r->hotel, $r->notes,
                    collect(EnquiryResource::readableDetails($r))->map(fn ($v, $k) => "{$k}: {$v}")->join(' | '), $r->admin_notes,
                    $r->channel, $r->utm_campaign, $r->utm_term, $r->utm_source, $r->utm_medium, $r->ad_click_id ? strstr($r->ad_click_id, ':', true) : null, $r->landing_page, $r->source_page, $r->referrer,
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function getTabs(): array
    {
        $model = static::$resource::getModel();
        $tabs = ['all' => Tab::make('All')];
        foreach ($model::STATUSES as $key => $label) {
            $count = EnquiryResource::scopeType($model::where('status', $key), $this->type)->count();
            $tabs[$key] = Tab::make($label)->badge($count ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $key));
        }
        return $tabs;
    }
}
