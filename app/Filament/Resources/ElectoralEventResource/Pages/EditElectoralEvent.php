<?php

namespace App\Filament\Resources\ElectoralEventResource\Pages;

use App\Filament\Resources\ElectoralEventResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditElectoralEvent extends EditRecord
{
    protected static string $resource = ElectoralEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
