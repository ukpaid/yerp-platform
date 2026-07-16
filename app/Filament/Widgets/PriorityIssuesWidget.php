<?php

namespace App\Filament\Widgets;

use App\Models\CitizenReport;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class PriorityIssuesWidget extends BaseWidget
{
    protected static ?string $heading = 'Top Priority Issues';
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                CitizenReport::query()
                     ->selectRaw('MIN(id) as id, category, COUNT(*) as total_reports, MAX(severity) as severity')
                     ->groupBy('category')
                     ->orderByDesc('total_reports')
            )
            ->columns([
                Tables\Columns\TextColumn::make('category')->badge()->label('Issue'),
                Tables\Columns\TextColumn::make('total_reports')->label('Reports')->sortable(),
                Tables\Columns\TextColumn::make('severity')->badge()->color(fn ($state) => match ($state) {
                    'critical' => 'danger',
                    'high' => 'warning',
                    'medium' => 'info',
                    default => 'gray',
                }),
            ]);
    }
}
