<?php

namespace App\Filament\Resources\ElectoralCycleResource\Pages;

use App\Filament\Resources\ElectoralCycleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditElectoralCycle extends EditRecord
{
    protected static string $resource = ElectoralCycleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
