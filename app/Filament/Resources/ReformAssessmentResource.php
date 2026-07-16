<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReformAssessmentResource\Pages;
use App\Filament\Resources\ReformResource;
use App\Models\ReformAssessment;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ReformAssessmentResource extends Resource
{
    protected static ?string $model = ReformAssessment::class;

    protected static ?string $navigationGroup =
        'Assessment Management';

    protected static ?string $navigationLabel =
        'Assessment Workspace';

    protected static ?string $navigationIcon =
        'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel =
        'Assessment';

    protected static ?string $pluralModelLabel =
        'Assessment Workspace';

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn ($query) => $query->with([
                    'reform',
                    'electoralEvent',
                    'electoralContest',
                ])
            )
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('reform.title')
                    ->label('Reform')
                    ->weight('bold')
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('electoralEvent.name')
                    ->label('Election')
                    ->placeholder('National Baseline')
                    ->description(
                        fn (ReformAssessment $record): ?string =>
                            $record->electoralContest?->name
                    )
                    ->wrap(),

                Tables\Columns\TextColumn::make('assessment_context')
                    ->label('Assessment Type')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            $state === 'baseline'
                                ? 'National Baseline'
                                : 'Event Assessment'
                    )
                    ->color(
                        fn (?string $state): string =>
                            $state === 'baseline'
                                ? 'info'
                                : 'success'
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
                    ->label('Period')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Last Edited')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make(
                    'assessment_context'
                )
                    ->label('Assessment Type')
                    ->options([
                        'baseline' => 'National Baseline',
                        'event_final' => 'Event Assessment',
                    ]),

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

                            if (
                                $record->assessment_context ===
                                'baseline'
                            ) {
                                return $url;
                            }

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
                Pages\ListReformAssessments::route('/'),
        ];
    }
}
