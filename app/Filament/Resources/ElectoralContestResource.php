<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ElectoralContestResource\Pages;
use App\Models\ElectoralContest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ElectoralContestResource extends Resource
{
    protected static ?string $model = ElectoralContest::class;

    protected static ?string $navigationGroup = 'Election Calendar';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Electoral Contests';

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $modelLabel = 'Electoral Contest';

    protected static ?string $pluralModelLabel = 'Electoral Contests';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(12)
            ->schema([
                Forms\Components\Section::make('Contest Information')
                    ->description(
                        'Create the specific office or geographic contest within an electoral event.'
                    )
                    ->columns(12)
                    ->columnSpanFull()
                    ->schema([
                        Forms\Components\Select::make('electoral_event_id')
                            ->label('Electoral Event')
                            ->relationship(
                                name: 'event',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) =>
                                    $query->orderByDesc('election_date')
                            )
                            ->searchable()
                            ->preload()
                            ->default(
                                fn (): ?int =>
                                    request()->integer('electoral_event_id') ?: null
                            )
                            ->required()
                            ->live()
                            ->columnSpan(6),

                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Governor — Osun State')
                            ->columnSpan(6),

                        Forms\Components\Select::make('office_type')
                            ->label('Office')
                            ->options([
                                'president' => 'President',
                                'senate' => 'Senate',
                                'house_of_representatives' =>
                                    'House of Representatives',
                                'governor' => 'Governor',
                                'state_house_of_assembly' =>
                                    'State House of Assembly',
                                'area_council_chairman' =>
                                    'Area Council Chairman',
                                'councillor' => 'Councillor',
                                'other' => 'Other',
                            ])
                            ->searchable()
                            ->required()
                            ->columnSpan(4),

                        Forms\Components\Select::make('scope')
                            ->options([
                                'national' => 'National',
                                'state' => 'State',
                                'senatorial_district' =>
                                    'Senatorial District',
                                'federal_constituency' =>
                                    'Federal Constituency',
                                'state_constituency' =>
                                    'State Constituency',
                                'lga' => 'Local Government Area',
                                'ward' => 'Ward',
                            ])
                            ->required()
                            ->live()
                            ->columnSpan(4),

                        Forms\Components\DatePicker::make('election_date')
                            ->label('Election Date')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->closeOnDateSelection()
                            ->helperText(
                                'Use this if the contest date differs from the parent event.'
                            )
                            ->columnSpan(4),

                        Forms\Components\Select::make('state_id')
                            ->label('State')
                            ->relationship(
                                name: 'state',
                                titleAttribute: 'name'
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->visible(
                                fn (Forms\Get $get): bool =>
                                    in_array(
                                        $get('scope'),
                                        [
                                            'state',
                                            'senatorial_district',
                                            'federal_constituency',
                                            'state_constituency',
                                            'lga',
                                            'ward',
                                        ],
                                        true
                                    )
                            )
                            ->required(
                                fn (Forms\Get $get): bool =>
                                    in_array(
                                        $get('scope'),
                                        [
                                            'state',
                                            'senatorial_district',
                                            'federal_constituency',
                                            'state_constituency',
                                            'lga',
                                            'ward',
                                        ],
                                        true
                                    )
                            )
                            ->columnSpan(6),

                        Forms\Components\Select::make('lga_id')
                            ->label('LGA')
                            ->relationship(
                                name: 'lga',
                                titleAttribute: 'name',
                                modifyQueryUsing:
                                    fn (
                                        Builder $query,
                                        Forms\Get $get
                                    ): Builder =>
                                        $get('state_id')
                                            ? $query->where(
                                                'state_id',
                                                $get('state_id')
                                            )
                                            : $query->whereRaw('1 = 0')
                            )
                            ->searchable()
                            ->preload()
                            ->visible(
                                fn (Forms\Get $get): bool =>
                                    in_array(
                                        $get('scope'),
                                        ['lga', 'ward'],
                                        true
                                    )
                            )
                            ->required(
                                fn (Forms\Get $get): bool =>
                                    in_array(
                                        $get('scope'),
                                        ['lga', 'ward'],
                                        true
                                    )
                            )
                            ->columnSpan(6),

                        Forms\Components\TextInput::make(
                            'jurisdiction_name'
                        )
                            ->label('Jurisdiction Name')
                            ->placeholder(
                                'Osun State, FCT Senatorial District, Ward 4'
                            )
                            ->helperText(
                                'Use this for constituency, district or ward names not stored as separate records.'
                            )
                            ->columnSpan(8),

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
                            ->columnSpan(4),

                        Forms\Components\Toggle::make('published')
                            ->label('Publicly Visible')
                            ->default(true)
                            ->inline(false)
                            ->columnSpan(4),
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
                        fn (ElectoralContest $record): ?string =>
                            $record->event?->name
                    )
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('office_type')
                    ->label('Office')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            Str::headline($state ?? 'other')
                    )
                    ->color('primary'),

                Tables\Columns\TextColumn::make('scope')
                    ->badge()
                    ->formatStateUsing(
                        fn (?string $state): string =>
                            Str::headline($state ?? 'state')
                    )
                    ->color('gray'),

                Tables\Columns\TextColumn::make('state.name')
                    ->label('State')
                    ->placeholder('Nationwide')
                    ->searchable(),

                Tables\Columns\TextColumn::make('lga.name')
                    ->label('LGA')
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('election_date')
                    ->label('Election Date')
                    ->date('d M Y')
                    ->placeholder(
                        fn (ElectoralContest $record): string =>
                            $record->event?->election_date
                                ? $record->event->election_date->format(
                                    'd M Y'
                                )
                                : 'Not set'
                    )
                    ->sortable(),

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
                                'planned',
                                'upcoming' => 'warning',
                                'postponed' => 'danger',
                                'cancelled' => 'gray',
                                default => 'gray',
                            }
                    ),

                Tables\Columns\TextColumn::make('assessments_count')
                    ->counts('assessments')
                    ->label('Assessments')
                    ->badge()
                    ->color('success'),

                Tables\Columns\IconColumn::make('published')
                    ->label('Public')
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->since()
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make(
                    'electoral_event_id'
                )
                    ->label('Electoral Event')
                    ->relationship('event', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('office_type')
                    ->label('Office')
                    ->options([
                        'president' => 'President',
                        'senate' => 'Senate',
                        'house_of_representatives' =>
                            'House of Representatives',
                        'governor' => 'Governor',
                        'state_house_of_assembly' =>
                            'State House of Assembly',
                        'area_council_chairman' =>
                            'Area Council Chairman',
                        'councillor' => 'Councillor',
                        'other' => 'Other',
                    ]),

                Tables\Filters\SelectFilter::make('state_id')
                    ->label('State')
                    ->relationship('state', 'name')
                    ->searchable()
                    ->preload(),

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
                Tables\Actions\Action::make('assess_reform')
                    ->label('Assess Reform')
                    ->icon('heroicon-o-chart-bar-square')
                    ->color('success')
                    ->url(
                        fn (ElectoralContest $record): string =>
                            ReformResource::getUrl('index') .
                            '?event=' .
                            $record->electoral_event_id .
                            '&contest=' .
                            $record->id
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
                Pages\ListElectoralContests::route('/'),

            'create' =>
                Pages\CreateElectoralContest::route('/create'),

            'edit' =>
                Pages\EditElectoralContest::route(
                    '/{record}/edit'
                ),
        ];
    }
}
