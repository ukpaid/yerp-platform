<?php

namespace App\Filament\Resources\ReformDocumentResource\Pages;

use App\Filament\Resources\ReformDocumentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReformDocuments extends ListRecords
{
    protected static string $resource = ReformDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
