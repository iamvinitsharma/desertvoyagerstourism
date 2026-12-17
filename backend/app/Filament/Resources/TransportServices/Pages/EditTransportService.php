<?php

namespace App\Filament\Resources\TransportServices\Pages;

use App\Filament\Resources\TransportServices\TransportServiceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTransportService extends EditRecord
{
    protected static string $resource = TransportServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
