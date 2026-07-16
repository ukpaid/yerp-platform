<?php

namespace App\Filament\Resources\ReformResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Evidence & Documents';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Document Details')
                ->schema([
                    Forms\Components\TextInput::make('title')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Select::make('document_type')
                        ->options([
                            'Electoral Act' => 'Electoral Act',
                            'INEC Regulation' => 'INEC Regulation',
                            'Press Release' => 'Press Release',
                            'Court Judgment' => 'Court Judgment',
                            'Policy Brief' => 'Policy Brief',
                            'Research Report' => 'Research Report',
                            'Media Report' => 'Media Report',
                            'Other' => 'Other',
                        ])
                        ->searchable(),

                    Forms\Components\FileUpload::make('file_path')
                        ->label('Upload Document')
                        ->directory('reform-documents')
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('source_url')
                        ->label('Source URL')
                        ->url()
                        ->columnSpanFull(),

                    Forms\Components\DatePicker::make('published_date'),

                    Forms\Components\Toggle::make('public')
                        ->label('Publicly visible')
                        ->default(true),
                ])
                ->columns(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('published_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('document_type')
                    ->badge()
                    ->searchable(),

                Tables\Columns\TextColumn::make('published_date')
                    ->date()
                    ->sortable(),

                Tables\Columns\IconColumn::make('public')
                    ->boolean()
                    ->label('Public'),

                Tables\Columns\TextColumn::make('source_url')
                    ->label('Source')
                    ->limit(35)
                    ->url(fn ($record) => $record->source_url, true),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Add Document'),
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
