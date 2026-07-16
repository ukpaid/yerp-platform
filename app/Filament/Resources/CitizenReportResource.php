<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CitizenReportResource\Pages;
use App\Models\CitizenReport;
use App\Models\Reform;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Exports\CitizenReportExporter;
use Filament\Tables\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;

class CitizenReportResource extends Resource
{
    protected static ?string $model = CitizenReport::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';
    protected static ?string $navigationGroup = 'Citizen Reporting';
    protected static ?string $navigationLabel = 'Citizen Reports';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Report Classification')
                ->schema([
                    Forms\Components\TextInput::make('reference')
                        ->required()
                        ->unique(ignoreRecord: true),

                    Forms\Components\Select::make('reform_id')
                        ->label('Linked Reform')
                        ->options(Reform::query()->pluck('title', 'id'))
                        ->searchable(),

                    Forms\Components\Select::make('category')
                        ->options([
                            'CVR Challenge' => 'CVR Challenge',
                            'PVC Collection' => 'PVC Collection',
                            'Downloadable PVC' => 'Downloadable PVC',
                            'BVAS / Accreditation' => 'BVAS / Accreditation',
                            'IReV / Result Upload' => 'IReV / Result Upload',
                            'Accessibility Barrier' => 'Accessibility Barrier',
                            'Vote Buying' => 'Vote Buying',
                            'Violence / Intimidation' => 'Violence / Intimidation',
                            'Party Primary' => 'Party Primary',
                            'Other' => 'Other',
                        ])
                        ->required(),

                    Forms\Components\Select::make('severity')
                        ->options([
                            'low' => 'Low',
                            'medium' => 'Medium',
                            'high' => 'High',
                            'critical' => 'Critical',
                        ])
                        ->default('medium')
                        ->required(),

                    Forms\Components\Select::make('status')
                        ->options([
                            'received' => 'Received',
                            'under_review' => 'Under Review',
                            'verified' => 'Verified',
                            'referred' => 'Referred',
                            'resolved' => 'Resolved',
                            'rejected' => 'Rejected',
                        ])
                        ->default('received')
                        ->required(),

                    Forms\Components\Select::make('verification_status')
                        ->options([
                            'pending_review' => 'Pending Review',
                            'verified' => 'Verified',
                            'unverified' => 'Unverified',
                            'rejected' => 'Rejected',
                        ])
                        ->default('pending_review')
                        ->required(),
                ])
                ->columns(2),

                Forms\Components\Section::make('Reporter Information')
        ->schema([
            Forms\Components\Toggle::make('anonymous')
                ->label('Anonymous report')
                ->default(false),

            Forms\Components\Select::make('age_group')
                ->label('Age Group')
                ->options([
                    '18-24' => '18–24',
                    '25-34' => '25–34',
                    '35-44' => '35–44',
                    '45-54' => '45–54',
                    '55-64' => '55–64',
                    '65+' => '65+',
                    'prefer_not_to_say' => 'Prefer not to say',
                ])
                ->placeholder('Not provided'),

            Forms\Components\TextInput::make('reporter_name'),

            Forms\Components\TextInput::make('reporter_phone')
                ->tel(),

            Forms\Components\TextInput::make('reporter_email')
                ->email(),
        ])
        ->columns(2),

            Forms\Components\Section::make('Location')
                ->schema([
                    Forms\Components\TextInput::make('state_id')
                        ->label('State ID')
                        ->numeric(),

                    Forms\Components\TextInput::make('lga_id')
                        ->label('LGA ID')
                        ->numeric(),

                    Forms\Components\TextInput::make('ward'),
                    Forms\Components\TextInput::make('polling_unit'),

                    Forms\Components\TextInput::make('latitude')->numeric(),
                    Forms\Components\TextInput::make('longitude')->numeric(),
                ])
                ->columns(2),

            Forms\Components\Section::make('Incident Details')
                ->schema([
                    Forms\Components\DatePicker::make('incident_date'),
                    Forms\Components\TextInput::make('incident_time'),
                    Forms\Components\TextInput::make('people_affected')->numeric(),
                    Forms\Components\Toggle::make('has_witnesses'),

                    Forms\Components\Textarea::make('description')
                        ->required()
                        ->rows(6)
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Forms\Components\Section::make('Verification')
                ->schema([
                    Forms\Components\TextInput::make('verified_by')
                        ->numeric(),

                    Forms\Components\DateTimePicker::make('verified_at'),
                    Forms\Components\DateTimePicker::make('resolved_at'),
                ])
                ->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('reference')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->searchable(),

                Tables\Columns\TextColumn::make('severity')
                    ->badge()
                    ->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'critical' => 'danger',
                        'high' => 'warning',
                        'medium' => 'info',
                        'low' => 'gray',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'verified', 'resolved' => 'success',
                        'under_review', 'referred' => 'warning',
                        'rejected' => 'danger',
                        'received' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('verification_status')
                    ->label('Verification')
                    ->badge()
                    ->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'pending_review' => 'warning',
                        'rejected' => 'danger',
                        'unverified' => 'gray',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('reporter_name')
                    ->label('Reporter')
                    ->searchable()
                    ->placeholder('Anonymous'),

                Tables\Columns\TextColumn::make('age_group')
                        ->label('Age Group')
                        ->badge()
                        ->formatStateUsing(
                            fn (?string $state): string => match ($state) {
                                '18-24' => '18–24',
                                '25-34' => '25–34',
                                '35-44' => '35–44',
                                '45-54' => '45–54',
                                '55-64' => '55–64',
                                '65+' => '65+',
                                'prefer_not_to_say' => 'Not disclosed',
                                null, '' => 'Not provided',
                                default => $state,
                            }
                        )
                        ->color('gray')
                        ->sortable()
                        ->toggleable(),


                Tables\Columns\TextColumn::make('description')
                    ->limit(55)
                    ->wrap()
                    ->searchable(),

                Tables\Columns\IconColumn::make('anonymous')
                    ->boolean(),

                Tables\Columns\TextColumn::make('incident_date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Submitted')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'CVR Challenge' => 'CVR Challenge',
                        'PVC Collection' => 'PVC Collection',
                        'Downloadable PVC' => 'Downloadable PVC',
                        'BVAS / Accreditation' => 'BVAS / Accreditation',
                        'IReV / Result Upload' => 'IReV / Result Upload',
                        'Accessibility Barrier' => 'Accessibility Barrier',
                        'Vote Buying' => 'Vote Buying',
                        'Violence / Intimidation' => 'Violence / Intimidation',
                        'Party Primary' => 'Party Primary',
                        'Other' => 'Other',
                    ]),

                Tables\Filters\SelectFilter::make('age_group')
                        ->label('Age Group')
                        ->options([
                            '18-24' => '18–24',
                            '25-34' => '25–34',
                            '35-44' => '35–44',
                            '45-54' => '45–54',
                            '55-64' => '55–64',
                            '65+' => '65+',
                            'prefer_not_to_say' => 'Prefer not to say',
                        ]),


                Tables\Filters\SelectFilter::make('severity')
                    ->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                        'critical' => 'Critical',
                    ]),

                Tables\Filters\SelectFilter::make('verification_status')
                    ->label('Verification')
                    ->options([
                        'pending_review' => 'Pending Review',
                        'verified' => 'Verified',
                        'unverified' => 'Unverified',
                        'rejected' => 'Rejected',
                    ]),
            ])

            ->headerActions([
                ExportAction::make('export')
                    ->label('Export Citizen Reports')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->exporter(CitizenReportExporter::class)
                    ->formats([
                        ExportFormat::Csv,
                        ExportFormat::Xlsx,
                    ])
                    ->fileName(
                        fn (): string =>
                            'yerp-citizen-reports-' .
                            now()->format('Y-m-d-His')
                    ),
            ])

            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('mark_verified')
                    ->label('Verify')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(fn (CitizenReport $record) => $record->update([
                        'status' => 'verified',
                        'verification_status' => 'verified',
                        'verified_at' => now(),
                        'verified_by' => auth()->id(),
                    ])),

                Tables\Actions\Action::make('mark_resolved')
                    ->label('Resolve')
                    ->icon('heroicon-o-flag')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->action(fn (CitizenReport $record) => $record->update([
                        'status' => 'resolved',
                        'resolved_at' => now(),
                    ])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCitizenReports::route('/'),
            'create' => Pages\CreateCitizenReport::route('/create'),
            'edit' => Pages\EditCitizenReport::route('/{record}/edit'),
        ];
    }
}
