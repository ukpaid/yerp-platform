<?php

namespace App\Filament\Resources\ReformResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TimelinesRelationManager extends RelationManager
{
    protected static string $relationship = 'timelines';

    protected static ?string $title = 'Implementation Timeline';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Timeline Milestone')
                ->schema([
                    Forms\Components\TextInput::make('milestone_title')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\DatePicker::make('milestone_date'),

                    Forms\Components\TextInput::make('sort_order')
                        ->numeric()
                        ->default(1),

                    Forms\Components\Select::make('milestone_status')
                        ->options([
                            'Pending' => 'Pending',
                            'In Progress' => 'In Progress',
                            'Completed' => 'Completed',
                            'Delayed' => 'Delayed',
                            'Cancelled' => 'Cancelled',
                        ])
                        ->default('Pending')
                        ->required(),

                    Forms\Components\Textarea::make('milestone_description')
                        ->rows(5)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->recordTitleAttribute('milestone_title')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\TextColumn::make('milestone_title')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('milestone_date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('milestone_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'Completed' => 'success',
                        'In Progress' => 'warning',
                        'Delayed' => 'danger',
                        'Cancelled' => 'gray',
                        default => 'info',
                    }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Add Milestone'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
