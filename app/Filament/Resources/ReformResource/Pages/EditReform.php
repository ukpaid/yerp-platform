<?php

namespace App\Filament\Resources\ReformResource\Pages;

use App\Filament\Resources\ReformResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReform extends EditRecord
{
    protected static string $resource = ReformResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
