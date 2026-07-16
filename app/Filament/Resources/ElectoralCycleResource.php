<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ElectoralCycleResource\Pages;
use App\Models\ElectoralCycle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ElectoralCycleResource extends Resource
{
    protected static ?string $model = ElectoralCycle::class;

    protected static ?string $navigationGroup = 'Election Calendar';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Electoral Cycles';

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $modelLabel = 'Electoral Cycle';

    protected static ?string $pluralModelLabel = 'Electoral Cycles';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(12)
            ->schema([

                Forms\Components\Section::make('Cycle Information')
                    ->columns(12)
                    ->columnSpanFull()
                    ->schema([

                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('slug', Str::slug($state));
                            })
                            ->columnSpan(8),

                        Forms\Components\TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->columnSpan(4),

                        Forms\Components\Select::make('cycle_type')
                            ->options([
                                'general' => 'General Election Cycle',
                                'off_cycle' => 'Off-Cycle Elections',
                                'local' => 'Local Government Elections',
                                'referendum' => 'Referendum',
                                'other' => 'Other',
                            ])
                            ->required()
                            ->columnSpan(4),

                        Forms\Components\DatePicker::make('start_date')
                            ->native(false)
                            ->columnSpan(4),

                        Forms\Components\DatePicker::make('end_date')
                            ->native(false)
                            ->columnSpan(4),

                        Forms\Components\Textarea::make('description')
                            ->rows(5)
                            ->columnSpanFull(),

                    ]),

                Forms\Components\Section::make('Status')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([

                        Forms\Components\Toggle::make('active')
                            ->default(true),

                        Forms\Components\Toggle::make('published')
                            ->default(true),

                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([

                Tables\Columns\TextColumn::make('name')
                    ->weight('bold')
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('cycle_type')
                    ->colors([
                        'success' => 'general',
                        'warning' => 'off_cycle',
                        'primary' => 'local',
                        'gray' => 'other',
                    ]),

                Tables\Columns\TextColumn::make('start_date')
                    ->date(),

                Tables\Columns\TextColumn::make('end_date')
                    ->date(),

                Tables\Columns\IconColumn::make('active')
                    ->boolean(),

                Tables\Columns\IconColumn::make('published')
                    ->boolean(),

                Tables\Columns\TextColumn::make('events_count')
                    ->counts('events')
                    ->label('Events'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->since(),
            ])

            ->filters([

                Tables\Filters\TernaryFilter::make('active'),

                Tables\Filters\TernaryFilter::make('published'),

            ])

            ->actions([

              Tables\Actions\Action::make('add_event')
                ->label('Add Event')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->url(
                    fn (ElectoralCycle $record): string =>
                        ElectoralEventResource::getUrl(
                            'create',
                        [
                              'electoral_cycle_id' =>
                                $record->id,
                        ]
                    )
            ),

                Tables\Actions\EditAction::make(),

            ])

            ->bulkActions([

                Tables\Actions\DeleteBulkAction::make(),

            ]);
    }

    public static function getRelations(): array
    {
        return [

        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListElectoralCycles::route('/'),
            'create' => Pages\CreateElectoralCycle::route('/create'),
            'edit' => Pages\EditElectoralCycle::route('/{record}/edit'),
        ];
    }
}
