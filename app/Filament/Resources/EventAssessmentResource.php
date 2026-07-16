<?php

namespace App\Filament\Resources;

use App\Filament\Pages\StartEventAssessment;
use App\Filament\Resources\EventAssessmentResource\Pages;
use App\Models\ReformAssessment;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class EventAssessmentResource extends Resource
{
    protected static ?string $model = ReformAssessment::class;

    protected static ?string $navigationGroup =
        'Assessment Management';

    protected static ?string $navigationLabel =
        'Event Assessments';

    protected static ?string $navigationIcon =
        'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel =
        'Event Assessment';

    protected static ?string $pluralModelLabel =
        'Event Assessments';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('assessment_context', 'event_final')
            ->whereNotNull('electoral_event_id')
            ->with([
                'reform',
                'electoralEvent',
                'electoralContest',
                'answers',
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('reform.title')
                    ->label('Reform')
                    ->weight('bold')
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make(
                    'electoralEvent.name'
                )
                    ->label('Electoral Event')
                    ->searchable()
                    ->wrap()
                    ->description(
                        fn (ReformAssessment $record): ?string =>
                            $record->electoralContest?->name
                    ),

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
                    ->label('Score')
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
                Tables\Filters\SelectFilter::make(
                    'electoral_event_id'
                )
                    ->label('Electoral Event')
                    ->relationship('electoralEvent', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'under_review' => 'Under Review',
                        'approved' => 'Approved',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),
            ])
            ->headerActions([
                Tables\Actions\Action::make('startAssessment')
                    ->label('Start New Event Assessment')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->url(
                        fn (): string =>
                            StartEventAssessment::getUrl()
                    ),
            ])
            ->actions([
                Tables\Actions\Action::make('continue')
                    ->label(
                        fn (ReformAssessment $record): string =>
                            $record->completion_percentage > 0
                                ? 'Continue'
                                : 'Start'
                    )
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('success')
                    ->url(
                        function (
                            ReformAssessment $record
                        ): string {
                            $url = ReformResource::getUrl(
                                'assess',
                                [
                                    'record' =>
                                        $record->reform_id,
                                ]
                            );

                            return $url . '?' .
                                http_build_query([
                                    'event' =>
                                        $record->electoral_event_id,

                                    'contest' =>
                                        $record->electoral_contest_id,

                                    'context' =>
                                        'event_final',
                                ]);
                        }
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
                Pages\ListEventAssessments::route('/'),
        ];
    }
}
