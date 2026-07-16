<?php

namespace App\Filament\Resources\ReformResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class UpdatesRelationManager extends RelationManager
{
    protected static string $relationship = 'updates';

    protected static ?string $title = 'Progress Updates';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Update Details')
                ->schema([
                    Forms\Components\TextInput::make('title')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\DatePicker::make('update_date')
                        ->label('Update Date')
                        ->required(),

                    Forms\Components\Select::make('status')
                        ->options([
                            'Not Started' => 'Not Started',
                            'Delayed' => 'Delayed',
                            'Partial' => 'Partial',
                            'In Progress' => 'In Progress',
                            'Implemented' => 'Implemented',
                            'Monitoring' => 'Monitoring',
                        ])
                        ->required(),

                    Forms\Components\TextInput::make('score')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%'),

                    Forms\Components\TextInput::make('source_url')
                        ->label('Source URL')
                        ->url()
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('description')
                        ->rows(5)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('update_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('update_date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'Implemented' => 'success',
                        'In Progress', 'Partial' => 'warning',
                        'Delayed' => 'danger',
                        'Monitoring' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('score')
                    ->suffix('%')
                    ->sortable(),

                Tables\Columns\TextColumn::make('source_url')
                    ->label('Source')
                    ->limit(35)
                    ->url(fn ($record) => $record->source_url, true),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Add Update'),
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
