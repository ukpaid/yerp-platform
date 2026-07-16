<?php

namespace App\Filament\Resources\ReformRecommendationResource\Pages;

use App\Filament\Resources\ReformRecommendationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReformRecommendations extends ListRecords
{
    protected static string $resource = ReformRecommendationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
