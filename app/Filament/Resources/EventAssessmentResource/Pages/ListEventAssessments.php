<?php

namespace App\Filament\Resources\EventAssessmentResource\Pages;

use App\Filament\Resources\EventAssessmentResource;
use Filament\Resources\Pages\ListRecords;

class ListEventAssessments extends ListRecords
{
    protected static string $resource =
        EventAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
