<?php

namespace App\Filament\Resources\ElectoralEventResource\Pages;

use App\Filament\Resources\ElectoralEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListElectoralEvents extends ListRecords
{
    protected static string $resource = ElectoralEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
