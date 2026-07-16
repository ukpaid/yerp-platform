<?php

namespace App\Filament\Resources\ReformScoringSectionResource\Pages;

use App\Filament\Resources\ReformScoringSectionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReformScoringSections extends ListRecords
{
    protected static string $resource = ReformScoringSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
