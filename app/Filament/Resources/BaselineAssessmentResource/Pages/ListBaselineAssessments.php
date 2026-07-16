<?php

namespace App\Filament\Resources\BaselineAssessmentResource\Pages;

use App\Filament\Resources\BaselineAssessmentResource;
use Filament\Resources\Pages\ListRecords;

class ListBaselineAssessments extends ListRecords
{
    protected static string $resource =
        BaselineAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
