<?php

namespace App\Filament\Resources\ReformAssessmentResource\Pages;

use App\Filament\Resources\ReformAssessmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReformAssessments extends ListRecords
{
    protected static string $resource = ReformAssessmentResource::class;

    protected function getHeaderActions(): array
    {
         return [];
    }
}
