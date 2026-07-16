<?php

namespace App\Filament\Resources\ReformScoringSectionResource\Pages;

use App\Filament\Resources\ReformScoringSectionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReformScoringSection extends EditRecord
{
    protected static string $resource = ReformScoringSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
