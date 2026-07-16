<?php

namespace App\Filament\Resources\ReformScoringQuestionResource\Pages;

use App\Filament\Resources\ReformScoringQuestionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReformScoringQuestion extends EditRecord
{
    protected static string $resource = ReformScoringQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
