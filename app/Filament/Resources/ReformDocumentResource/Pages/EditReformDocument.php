<?php

namespace App\Filament\Resources\ReformDocumentResource\Pages;

use App\Filament\Resources\ReformDocumentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReformDocument extends EditRecord
{
    protected static string $resource = ReformDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
