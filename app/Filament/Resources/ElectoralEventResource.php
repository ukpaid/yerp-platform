<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ElectoralEventResource\Pages;
use App\Filament\Resources\ElectoralContestResource;
use App\Models\ElectoralEvent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ElectoralEventResource extends Resource
{
    protected static ?string $model = ElectoralEvent::class;

    protected static ?string $navigationGroup = 'Election Calendar';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Electoral Events';

    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $modelLabel = 'Electoral Event';

    protected static ?string $pluralModelLabel = 'Electoral Events';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(12)
            ->schema([
                Forms\Components\Section::make('Event Information')
                    ->description(
                        'Create an election event under an electoral cycle. An event may contain one or several contests.'
                    )
                    ->columns(12)
                    ->columnSpanFull()
                    ->schema([
                        Forms\Components\Select::make('electoral_cycle_id')
                            ->label('Electoral Cycle')
                            ->relationship(
                                name: 'cycle',
                                titleAttribute: 'name'
                            )
                            ->searchable()
                            ->preload()
                            ->default(
                                fn (): ?int =>
                                    request()->integer('electoral_cycle_id') ?: null
                            )
                            ->required()
                            ->columnSpan(6),

                        Forms\Components\Select::make('parent_event_id')
                            ->label('Parent Event')
                            ->relationship(
                                name: 'parent',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) =>
                                    $query->orderBy('election_date')
                            )
                            ->searchable()
                            ->preload()
                            ->helperText(
                                'Optional. Use this when the event belongs to a larger election, such as the 2027 General Election.'
                            )
                            ->columnSpan(6),

                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(
                                function (?string $state, callable $set): void {
                                    $set('slug', Str::slug($state ?? ''));
                                }
                            )
                            ->columnSpan(8),

                        Forms\Components\TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->columnSpan(4),

                        Forms\Components\Select::make('event_type')
                            ->label('Election Type')
                            ->options([
                                'general_election' =>
                                    'General Election',

                                'presidential_nass' =>
                                    'Presidential and National Assembly',

                                'governorship_state_assembly' =>
                                    'Governorship and State Assembly',

                                'governorship' =>
                                    'Governorship Election',

                                'national_assembly' =>
                                    'National Assembly Election',

                                'state_assembly' =>
                                    'State Assembly Election',

                                'area_council' =>
                                    'Area Council Election',

                                'local_government' =>
                                    'Local Government Election',

                                'bye_election' =>
                                    'Bye-Election',

                                'rerun' =>
                                    'Rerun Election',

                                'supplementary' =>
                                    'Supplementary Election',

                                'off_cycle_batch' =>
                                    'Multi-State Off-Cycle Election Batch',

                                'referendum' =>
                                    'Referendum',

                                'other' =>
                                    'Other',
                            ])
                            ->searchable()
                            ->required()
                            ->columnSpan(6),

                        Forms\Components\Select::make('status')
                            ->options([
                                'planned' => 'Planned',
                                'upcoming' => 'Upcoming',
                                'ongoing' => 'Ongoing',
                                'completed' => 'Completed',
                                'postponed' => 'Postponed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('planned')
                            ->required()
                            ->columnSpan(6),

                        Forms\Components\DatePicker::make('election_date')
                            ->label('Election Date')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->closeOnDateSelection()
                            ->columnSpan(4),

                        Forms\Components\DatePicker::make(
                            'observation_start_date'
                        )
                            ->label('Observation Start')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->closeOnDateSelection()
                            ->columnSpan(4),

                        Forms\Components\DatePicker::make(
                            'observation_end_date'
                        )
                            ->label('Observation End')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->closeOnDateSelection()
                            ->afterOrEqual('observation_start_date')
                            ->columnSpan(4),

                        Forms\Components\Textarea::make('description')
                            ->rows(5)
                            ->maxLength(5000)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('source_url')
                            ->label('Official Source URL')
                            ->url()
                            ->maxLength(255)
                            ->placeholder(
                                'https://www.inecnigeria.org/...'
                            )
                            ->helperText(
                                'Optional official notice, timetable or announcement for this election.'
                            )
                            ->columnSpan(8),

                        Forms\Components\Toggle::make('published')
                            ->label('Publicly Visible')
                            ->default(false)
                            ->inline(false)
                            ->columnSpan(4),
                    ]),

                Forms\Components\Section::make('How this event will be used')
                    ->collapsed()
                    ->columnSpanFull()
                    ->schema([
                        Forms\Components\Placeholder::make(
                            'event_usage_note'
                        )
                            ->label('')
                            ->content(
                                'Reform assessments and citizen reports can be linked to this event. Individual offices or states should be added as Electoral Contests.'
                            ),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('election_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->weight('bold')
                    ->description(
                        fn (ElectoralEvent $record): ?string =>
                            $record->cycle?->name
                    )
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('event_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            match ($state) {
                                'general_election' =>
                                    'General Election',

                                'presidential_nass' =>
                                    'Presidential / NASS',

                                'governorship_state_assembly' =>
                                    'Governorship / SHA',

                                'governorship' =>
                                    'Governorship',

                                'national_assembly' =>
                                    'National Assembly',

                                'state_assembly' =>
                                    'State Assembly',

                                'area_council' =>
                                    'Area Council',

                                'local_government' =>
                                    'Local Government',

                                'bye_election' =>
                                    'Bye-Election',

                                'rerun' =>
                                    'Rerun',

                                'supplementary' =>
                                    'Supplementary',

                                'off_cycle_batch' =>
                                    'Off-Cycle Batch',

                                'referendum' =>
                                    'Referendum',

                                default =>
                                    Str::headline($state ?? 'Other'),
                            }
                    )
                    ->color(
                        fn (?string $state): string =>
                            match ($state) {
                                'general_election',
                                'presidential_nass',
                                'governorship_state_assembly'
                                    => 'success',

                                'governorship',
                                'off_cycle_batch'
                                    => 'warning',

                                'bye_election',
                                'rerun',
                                'supplementary'
                                    => 'danger',

                                'area_council',
                                'local_government'
                                    => 'info',

                                default => 'gray',
                            }
                    ),

                Tables\Columns\TextColumn::make('election_date')
                    ->label('Election Date')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('Not set'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            Str::headline($state ?? 'planned')
                    )
                    ->color(
                        fn (?string $state): string =>
                            match ($state) {
                                'completed' => 'success',
                                'ongoing' => 'info',
                                'upcoming',
                                'planned' => 'warning',
                                'postponed' => 'danger',
                                'cancelled' => 'gray',
                                default => 'gray',
                            }
                    ),

                Tables\Columns\TextColumn::make('contests_count')
                    ->counts('contests')
                    ->label('Contests')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make(
                    'reform_assessments_count'
                )
                    ->counts('reformAssessments')
                    ->label('Assessments')
                    ->badge()
                    ->color('success'),

                Tables\Columns\IconColumn::make('published')
                    ->label('Public')
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make(
                    'electoral_cycle_id'
                )
                    ->label('Electoral Cycle')
                    ->relationship('cycle', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('event_type')
                    ->label('Event Type')
                    ->options([
                        'general_election' =>
                            'General Election',

                        'presidential_nass' =>
                            'Presidential and National Assembly',

                        'governorship_state_assembly' =>
                            'Governorship and State Assembly',

                        'governorship' =>
                            'Governorship Election',

                        'national_assembly' =>
                            'National Assembly Election',

                        'state_assembly' =>
                            'State Assembly Election',

                        'area_council' =>
                            'Area Council Election',

                        'local_government' =>
                            'Local Government Election',

                        'bye_election' =>
                            'Bye-Election',

                        'rerun' =>
                            'Rerun Election',

                        'supplementary' =>
                            'Supplementary Election',

                        'off_cycle_batch' =>
                            'Off-Cycle Batch',

                        'other' =>
                            'Other',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'planned' => 'Planned',
                        'upcoming' => 'Upcoming',
                        'ongoing' => 'Ongoing',
                        'completed' => 'Completed',
                        'postponed' => 'Postponed',
                        'cancelled' => 'Cancelled',
                    ]),

                Tables\Filters\TernaryFilter::make('published')
                    ->label('Public Visibility'),
            ])
            ->actions([
                Tables\Actions\Action::make('contests')
                    ->label('View Contests')
                    ->icon('heroicon-o-map-pin')
                    ->color('info')
                    ->url(
                        fn (ElectoralEvent $record): string =>
                            ElectoralContestResource::getUrl(
                                'index',
                                [
                                    'tableFilters' => [
                                        'electoral_event_id' => [
                                            'value' => $record->id,
                                        ],
                                    ],
                                ]
                            )
                    ),

                Tables\Actions\Action::make('start_assessment')
                    ->label('Start Assessment')
                    ->icon('heroicon-o-chart-bar-square')
                    ->color('success')
                    ->visible(
                        fn (ElectoralEvent $record): bool =>
                            $record->contests()->exists()
                    )
                    ->url(
                        fn (ElectoralEvent $record): string =>
                            ReformResource::getUrl('index') .
                            '?event=' . $record->id
                    ),

            Tables\Actions\Action::make('add_contest')
                ->label('Add Contest')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->url(
                    fn (ElectoralEvent $record): string =>
                        ElectoralContestResource::getUrl(
                          'create',
                          [
                            'electoral_event_id' =>
                              $record->id,
                          ]
                      )
          ),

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
            'index' =>
                Pages\ListElectoralEvents::route('/'),

            'create' =>
                Pages\CreateElectoralEvent::route('/create'),

            'edit' =>
                Pages\EditElectoralEvent::route(
                    '/{record}/edit'
                ),
        ];
    }
}
