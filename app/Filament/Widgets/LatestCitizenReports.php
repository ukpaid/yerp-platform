<?php

namespace App\Filament\Widgets;

use App\Models\CitizenReport;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestCitizenReports extends BaseWidget
{
    protected static ?string $heading = 'Latest Citizen Reports';
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(CitizenReport::query()->latest())
            ->columns([
                Tables\Columns\TextColumn::make('reference')
                    ->weight('bold')
                    ->searchable(),

                Tables\Columns\TextColumn::make('category')
                    ->badge(),

                Tables\Columns\TextColumn::make('severity')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'critical' => 'danger',
                        'high' => 'warning',
                        'medium' => 'info',
                        'low' => 'gray',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('verification_status')
                    ->label('Verification')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'verified' => 'success',
                        'pending_review' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('description')
                    ->limit(60),

                Tables\Columns\TextColumn::make('created_at')
                    ->since()
                    ->label('Submitted'),
            ]);
    }
}
