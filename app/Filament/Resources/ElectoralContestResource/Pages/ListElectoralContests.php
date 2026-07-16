<?php

namespace App\Filament\Resources\ElectoralContestResource\Pages;

use App\Filament\Resources\ElectoralContestResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListElectoralContests extends ListRecords
{
    protected static string $resource = ElectoralContestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
