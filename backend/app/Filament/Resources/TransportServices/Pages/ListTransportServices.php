<?php

namespace App\Filament\Resources\TransportServices\Pages;

use App\Filament\Resources\TransportServices\TransportServiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTransportServices extends ListRecords
{
    protected static string $resource = TransportServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
