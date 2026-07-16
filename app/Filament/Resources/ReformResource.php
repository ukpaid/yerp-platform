<?php

namespace App\Filament\Resources;

use App\Filament\Pages\StartEventAssessment;
use App\Filament\Resources\ReformResource\Pages;
use App\Filament\Resources\ReformResource\RelationManagers;
use App\Models\Reform;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ReformResource extends Resource
{
    protected static ?string $model = Reform::class;

    protected static ?string $navigationIcon =
        'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup =
        'Reform Management';

    protected static ?string $navigationLabel =
        'Electoral Reforms';

    protected static ?string $modelLabel =
        'Reform';

    protected static ?string $pluralModelLabel =
        'Electoral Reforms';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(
                    'Assessment Summary'
                )
                    ->description(
                        'The baseline score is calculated automatically from the Assessment Studio.'
                    )
                    ->schema([
                        Forms\Components\Placeholder::make(
                            'calculated_score'
                        )
                            ->label('Current National Baseline')
                            ->content(
                                fn (?Reform $record): string =>
                                    $record
                                        ? number_format(
                                            (float) (
                                                $record
                                                    ->latestAssessment
                                                    ?->overall_score
                                                ?? 0
                                            ),
                                            1
                                        ) . ' / 100'
                                        : 'Not assessed yet'
                            ),

                        Forms\Components\Placeholder::make(
                            'score_instruction'
                        )
                            ->label('Score Management')
                            ->content(
                                'Use the Baseline action to maintain the permanent national baseline. Use Event Assessment to assess implementation during a specific election.'
                            ),
                    ])
                    ->columns(2),

                Forms\Components\Section::make(
                    'Basic Information'
                )
                    ->description(
                        'Core reform identity and classification.'
                    )
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(
                                fn (
                                    ?string $state,
                                    callable $set
                                ) =>
                                    $set(
                                        'slug',
                                        Str::slug($state ?? '')
                                    )
                            ),

                        Forms\Components\TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('category')
                            ->options([
                                'Electoral Act 2026' =>
                                    'Electoral Act 2026',

                                'INEC Regulations' =>
                                    'INEC Regulations',

                                'Constitutional Reform' =>
                                    'Constitutional Reform',

                                'Youth Priorities' =>
                                    'Youth Priorities',

                                'Election Technology' =>
                                    'Election Technology',

                                'Accountability' =>
                                    'Accountability',
                            ])
                            ->searchable()
                            ->required(),

                        Forms\Components\Select::make('priority')
                            ->options([
                                'Low' => 'Low',
                                'Medium' => 'Medium',
                                'High' => 'High',
                                'Critical' => 'Critical',
                            ])
                            ->required()
                            ->default('Medium'),

                        Forms\Components\Select::make('status')
                            ->label('Editorial Status')
                            ->options([
                                'Not Started' => 'Not Started',
                                'Delayed' => 'Delayed',
                                'Partial' => 'Partial',
                                'In Progress' => 'In Progress',
                                'Implemented' => 'Implemented',
                                'Monitoring' => 'Monitoring',
                            ])
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make(
                    'Public Content'
                )
                    ->description(
                        'Content displayed on the public reform page.'
                    )
                    ->schema([
                        Forms\Components\TextInput::make('summary')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('overview')
                            ->rows(5)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make(
                            'what_changed'
                        )
                            ->rows(5)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make(
                            'why_it_matters'
                        )
                            ->rows(5)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make(
                            'youth_impact'
                        )
                            ->rows(5)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make(
                            'yerp_position'
                        )
                            ->rows(5)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make(
                    'Publishing Settings'
                )
                    ->schema([
                        Forms\Components\Toggle::make(
                            'featured'
                        )
                            ->label('Feature on dashboard')
                            ->default(true),

                        Forms\Components\Toggle::make(
                            'published'
                        )
                            ->label('Published publicly')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('overall_score', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Reform')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(
                        fn (Reform $record): ?string =>
                            $record->summary
                    )
                    ->wrap(),

                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('priority')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make(
                    'latestAssessment.overall_score'
                )
                    ->label('Baseline Score')
                    ->formatStateUsing(
                        fn ($state): string =>
                            number_format(
                                (float) ($state ?? 0),
                                0
                            ) . '%'
                    ),

                Tables\Columns\IconColumn::make('featured')
                    ->boolean(),

                Tables\Columns\IconColumn::make('published')
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\Action::make('baseline')
                    ->label('Baseline')
                    ->icon('heroicon-o-book-open')
                    ->color('warning')
                    ->url(
                        fn (Reform $record): string =>
                            static::getUrl(
                                'assess',
                                [
                                    'record' => $record->id,
                                ]
                            )
                    ),

                Tables\Actions\Action::make(
                    'event_assessment'
                )
                    ->label('Event Assessment')
                    ->icon('heroicon-o-calendar-days')
                    ->color('success')
                    ->url(
                        fn (Reform $record): string =>
                            StartEventAssessment::getUrl([
                                'reform' => $record->id,
                            ])
                    ),

                Tables\Actions\EditAction::make()
                    ->label('Edit'),

                Tables\Actions\ViewAction::make()
                    ->label('View'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\UpdatesRelationManager::class,
            RelationManagers\TimelinesRelationManager::class,
            RelationManagers\DocumentsRelationManager::class,
            RelationManagers\RecommendationsRelationManager::class,
            RelationManagers\ReportsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' =>
                Pages\ListReforms::route('/'),

            'create' =>
                Pages\CreateReform::route('/create'),

            'edit' =>
                Pages\EditReform::route(
                    '/{record}/edit'
                ),

            'assess' =>
                Pages\AssessReform::route(
                    '/{record}/assess'
                ),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('latestAssessment');
    }
}
