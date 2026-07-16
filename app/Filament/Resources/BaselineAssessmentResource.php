<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BaselineAssessmentResource\Pages;
use App\Models\ReformAssessment;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class BaselineAssessmentResource extends Resource
{
    protected static ?string $model = ReformAssessment::class;

    protected static ?string $navigationGroup =
        'Assessment Management';

    protected static ?string $navigationLabel =
        'Baseline Assessments';

    protected static ?string $navigationIcon =
        'heroicon-o-book-open';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel =
        'Baseline Assessment';

    protected static ?string $pluralModelLabel =
        'Baseline Assessments';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('assessment_context', 'baseline')
            ->whereNull('electoral_event_id')
            ->whereNull('electoral_contest_id')
            ->with([
                'reform',
                'answers',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('reform.title')
                    ->label('Electoral Reform')
                    ->weight('bold')
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('progress')
                    ->label('Progress')
                    ->getStateUsing(
                        fn (ReformAssessment $record): string =>
                            $record->answered_questions .
                            ' / ' .
                            $record->total_questions
                    )
                    ->description(
                        fn (ReformAssessment $record): string =>
                            number_format(
                                $record->completion_percentage,
                                1
                            ) . '% complete'
                    ),

                Tables\Columns\TextColumn::make('overall_score')
                    ->label('Baseline Score')
                    ->formatStateUsing(
                        fn ($state): string =>
                            number_format((float) $state, 1) .
                            ' / 100'
                    )
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            Str::headline($state ?? 'draft')
                    )
                    ->color(
                        fn (?string $state): string =>
                            match ($state) {
                                'published' => 'success',
                                'approved' => 'info',
                                'under_review' => 'warning',
                                'archived' => 'gray',
                                default => 'warning',
                            }
                    ),

                Tables\Columns\TextColumn::make('assessment_period')
                    ->label('Period'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Last Edited')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'under_review' => 'Under Review',
                        'approved' => 'Approved',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('continue')
                    ->label(
                        fn (ReformAssessment $record): string =>
                            $record->completion_percentage > 0
                                ? 'Continue Baseline'
                                : 'Start Baseline'
                    )
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('info')
                    ->url(
                        fn (ReformAssessment $record): string =>
                            ReformResource::getUrl(
                                'assess',
                                [
                                    'record' => $record->reform_id,
                                ]
                            )
                    ),

                Tables\Actions\DeleteAction::make()
                    ->visible(
                        fn (ReformAssessment $record): bool =>
                            $record->status === 'draft' &&
                            $record->answered_questions === 0
                    ),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' =>
                Pages\ListBaselineAssessments::route('/'),
        ];
    }
}
