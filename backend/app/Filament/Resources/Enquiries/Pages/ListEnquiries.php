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

class ListEnquiries extends ListRecords
{
    protected static string $resource = EnquiryResource::class;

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
                'Estimated total (AED)', 'Amount paid (AED)', 'Balance (AED)', 'Coupon', 'Discount (AED)', 'Customer', 'Phone', 'Email', 'Hotel / pickup', 'Customer notes', 'Details', 'Internal notes']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->ref, $r->created_at?->format('Y-m-d H:i'), Enquiry::KINDS[$r->kind] ?? $r->kind, Enquiry::STATUSES[$r->status] ?? $r->status,
                    $r->tour_title, $r->date?->format('Y-m-d'), $r->time_slot, $r->adults, $r->children, $r->infants,
                    $r->estimated_total, $r->amount_paid, $r->balance, $r->coupon_code, $r->discount, $r->customer_name, $r->phone, $r->email, $r->hotel, $r->notes,
                    collect(EnquiryResource::readableDetails($r))->map(fn ($v, $k) => "{$k}: {$v}")->join(' | '), $r->admin_notes,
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
            $count = $model::where('status', $key)->count();
            $tabs[$key] = Tab::make($label)->badge($count ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $key));
        }
        return $tabs;
    }
}
