<?php

namespace App\Filament\Resources\ReformAssessmentResource\Pages;

use App\Filament\Resources\ReformAssessmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReformAssessment extends EditRecord
{
    protected static string $resource = ReformAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
