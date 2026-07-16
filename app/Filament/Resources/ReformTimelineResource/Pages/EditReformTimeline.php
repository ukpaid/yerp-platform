<?php

namespace App\Filament\Resources\ReformTimelineResource\Pages;

use App\Filament\Resources\ReformTimelineResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReformTimeline extends EditRecord
{
    protected static string $resource = ReformTimelineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
