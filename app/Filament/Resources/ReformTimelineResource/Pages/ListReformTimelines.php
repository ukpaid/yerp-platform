<?php

namespace App\Filament\Resources\ReformTimelineResource\Pages;

use App\Filament\Resources\ReformTimelineResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReformTimelines extends ListRecords
{
    protected static string $resource = ReformTimelineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
