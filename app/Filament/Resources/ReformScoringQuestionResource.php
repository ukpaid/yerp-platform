<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReformScoringQuestionResource\Pages;
use App\Models\ReformScoringQuestion;
use App\Models\ReformScoringSection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReformScoringQuestionResource extends Resource
{
    protected static ?string $model = ReformScoringQuestion::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';
    protected static ?string $navigationGroup = 'Assessment Methodology';
    protected static ?string $navigationLabel = 'Scoring Questions';
    protected static ?string $modelLabel = 'Scoring Question';
    protected static ?string $pluralModelLabel = 'Scoring Questions';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Indicator / Question')
                ->schema([
                    Forms\Components\Select::make('reform_scoring_section_id')
                        ->label('Section')
                        ->options(ReformScoringSection::query()->orderBy('sort_order')->pluck('name', 'id'))
                        ->searchable()
                        ->required(),

                    Forms\Components\Textarea::make('question')
                        ->required()
                        ->rows(3)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('max_score')
                        ->numeric()
                        ->required(),

                    Forms\Components\TextInput::make('sort_order')
                        ->numeric()
                        ->default(0),

                    Forms\Components\Toggle::make('active')
                        ->default(true),

                    Forms\Components\Textarea::make('guidance')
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
                Tables\Columns\TextColumn::make('question')
                    ->label('Question')
                    ->searchable()
                    ->wrap()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('section.name')
                    ->label('Section')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('max_score')
                    ->label('Max')
                    ->sortable(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),

                Tables\Columns\IconColumn::make('active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('reform_scoring_section_id')
                    ->label('Section')
                    ->relationship('section', 'name'),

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
            'index' => Pages\ListReformScoringQuestions::route('/'),
            'create' => Pages\CreateReformScoringQuestion::route('/create'),
            'edit' => Pages\EditReformScoringQuestion::route('/{record}/edit'),
        ];
    }
}
