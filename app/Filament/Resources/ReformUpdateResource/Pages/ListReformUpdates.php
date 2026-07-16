<?php

namespace App\Filament\Resources\ReformUpdateResource\Pages;

use App\Filament\Resources\ReformUpdateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReformUpdates extends ListRecords
{
    protected static string $resource = ReformUpdateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
