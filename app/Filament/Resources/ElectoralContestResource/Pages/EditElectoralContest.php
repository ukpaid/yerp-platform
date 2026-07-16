<?php

namespace App\Filament\Resources\ElectoralContestResource\Pages;

use App\Filament\Resources\ElectoralContestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditElectoralContest extends EditRecord
{
    protected static string $resource = ElectoralContestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
