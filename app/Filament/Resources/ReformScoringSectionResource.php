<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReformScoringSectionResource\Pages;
use App\Models\AssessmentFramework;
use App\Models\ReformScoringSection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReformScoringSectionResource extends Resource
{
    protected static ?string $model = ReformScoringSection::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-group';
    protected static ?string $navigationGroup = 'Assessment Methodology';
    protected static ?string $navigationLabel = 'Scoring Sections';
    protected static ?string $modelLabel = 'Scoring Section';
    protected static ?string $pluralModelLabel = 'Scoring Sections';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Scoring Section')
                ->schema([
                    Forms\Components\Select::make('assessment_framework_id')
                        ->label('Assessment Framework')
                        ->options(AssessmentFramework::query()->pluck('name', 'id'))
                        ->searchable()
                        ->required(),

                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),

                    Forms\Components\TextInput::make('weight')
                        ->numeric()
                        ->suffix('%')
                        ->required(),

                    Forms\Components\TextInput::make('sort_order')
                        ->numeric()
                        ->default(0),

                    Forms\Components\Toggle::make('active')
                        ->default(true),

                    Forms\Components\Textarea::make('description')
                        ->rows(4)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Section')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('framework.name')
                    ->label('Framework')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('weight')
                    ->suffix('%')
                    ->sortable(),

                Tables\Columns\TextColumn::make('questions_count')
                    ->label('Questions')
                    ->counts('questions')
                    ->sortable(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),

                Tables\Columns\IconColumn::make('active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReformScoringSections::route('/'),
            'create' => Pages\CreateReformScoringSection::route('/create'),
            'edit' => Pages\EditReformScoringSection::route('/{record}/edit'),
        ];
    }
}
