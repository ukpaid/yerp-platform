<?php

namespace App\Filament\Resources\ReportEvidenceResource\Pages;

use App\Filament\Resources\ReportEvidenceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReportEvidence extends ListRecords
{
    protected static string $resource = ReportEvidenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
