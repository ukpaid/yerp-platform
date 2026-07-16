<?php

namespace App\Filament\Resources\ReformResource\Pages;

use App\Filament\Resources\ReformResource;
use Filament\Resources\Pages\Page;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;

class WorkspaceReform extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ReformResource::class;

    protected static string $view = 'filament.resources.reform-resource.pages.workspace-reform';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return $this->record->title . ' Workspace';
    }
}
