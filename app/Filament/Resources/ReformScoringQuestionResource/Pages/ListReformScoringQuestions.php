<?php

namespace App\Filament\Resources\ReformScoringQuestionResource\Pages;

use App\Filament\Resources\ReformScoringQuestionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReformScoringQuestions extends ListRecords
{
    protected static string $resource = ReformScoringQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
