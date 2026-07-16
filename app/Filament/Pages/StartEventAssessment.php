<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ReformResource;
use App\Models\ElectoralContest;
use App\Models\ElectoralCycle;
use App\Models\ElectoralEvent;
use App\Models\Reform;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use App\Models\ReformAssessment;

class StartEventAssessment extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon =
        'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup =
        'Election Calendar';

    protected static ?string $navigationLabel =
        'Start Event Assessment';

    protected static ?string $title =
        'Start Event Assessment';

    protected static ?int $navigationSort = 4;

    protected static string $view =
        'filament.pages.start-event-assessment';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'reform_id' => request()->integer('reform') ?: null,
            'electoral_cycle_id' =>
                request()->integer('cycle') ?: null,
            'electoral_event_id' =>
                request()->integer('event') ?: null,
            'electoral_contest_id' =>
                request()->integer('contest') ?: null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->columns(12)
            ->schema([
                Section::make('Choose the reform and election')
                    ->description(
                        'Create or continue an assessment for a specific electoral event.'
                    )
                    ->columns(12)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('reform_id')
                            ->label('Electoral Reform')
                            ->options(
                                fn (): array =>
                                    Reform::query()
                                        ->where('published', true)
                                        ->orderBy('title')
                                        ->pluck('title', 'id')
                                        ->all()
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpan(6),

                        Select::make('electoral_cycle_id')
                            ->label('Electoral Cycle')
                            ->options(
                                fn (): array =>
                                    ElectoralCycle::query()
                                        ->where('active', true)
                                        ->orderByDesc('start_date')
                                        ->pluck('name', 'id')
                                        ->all()
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(
                                function (Set $set): void {
                                    $set('electoral_event_id', null);
                                    $set('electoral_contest_id', null);
                                }
                            )
                            ->required()
                            ->columnSpan(6),

                        Select::make('electoral_event_id')
                            ->label('Electoral Event')
                            ->options(
                                function (Get $get): array {
                                    $cycleId = $get(
                                        'electoral_cycle_id'
                                    );

                                    if (! $cycleId) {
                                        return [];
                                    }

                                    return ElectoralEvent::query()
                                        ->where(
                                            'electoral_cycle_id',
                                            $cycleId
                                        )
                                        ->orderByDesc(
                                            'election_date'
                                        )
                                        ->pluck('name', 'id')
                                        ->all();
                                }
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->disabled(
                                fn (Get $get): bool =>
                                    ! $get('electoral_cycle_id')
                            )
                            ->afterStateUpdated(
                                fn (Set $set) =>
                                    $set(
                                        'electoral_contest_id',
                                        null
                                    )
                            )
                            ->required()
                            ->columnSpan(6),

                        Select::make('electoral_contest_id')
                            ->label('Electoral Contest')
                            ->options(
                                function (Get $get): array {
                                    $eventId = $get(
                                        'electoral_event_id'
                                    );

                                    if (! $eventId) {
                                        return [];
                                    }

                                    return ElectoralContest::query()
                                        ->where(
                                            'electoral_event_id',
                                            $eventId
                                        )
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all();
                                }
                            )
                            ->searchable()
                            ->preload()
                            ->disabled(
                                fn (Get $get): bool =>
                                    ! $get('electoral_event_id')
                            )
                            ->required()
                            ->columnSpan(6),

                        Select::make('assessment_context')
                            ->label('Assessment Stage')
                            ->options([
                                'pre_election' =>
                                    'Pre-Election',

                                'election_day' =>
                                    'Election Day',

                                'collation_results' =>
                                    'Collation and Results',

                                'post_election' =>
                                    'Post-Election',

                                'event_final' =>
                                    'Final Event Assessment',
                            ])
                            ->default('event_final')
                            ->required()
                            ->helperText(
                                'Select the stage of the electoral event being assessed.'
                            )
                            ->columnSpan(6),

                        Placeholder::make('context_explanation')
                            ->label('What the stages mean')
                            ->content(
                                new HtmlString(
                                    '<div style="color:#64748b;line-height:1.7;">
                                        <strong>Pre-Election:</strong> readiness, registration, voter education and preparations.<br>
                                        <strong>Election Day:</strong> accreditation, voting, accessibility and polling operations.<br>
                                        <strong>Collation and Results:</strong> result upload, collation, transmission and declaration.<br>
                                        <strong>Post-Election:</strong> complaints, reviews, litigation and lessons learned.<br>
                                        <strong>Final Event Assessment:</strong> consolidated score for the entire electoral event.
                                    </div>'
                                )
                            )
                            ->columnSpan(6),
                    ]),

                Section::make('Assessment identity')
                    ->description(
                        'The combination below creates a separate historical assessment and will not overwrite the national baseline.'
                    )
                    ->columnSpanFull()
                    ->schema([
                        Placeholder::make('assessment_preview')
                            ->label('')
                            ->content(
                                function (Get $get): HtmlString {
                                    $reform = Reform::find(
                                        $get('reform_id')
                                    );

                                    $event = ElectoralEvent::find(
                                        $get('electoral_event_id')
                                    );

                                    $contest =
                                        ElectoralContest::find(
                                            $get(
                                                'electoral_contest_id'
                                            )
                                        );

                                    $context = str(
                                        $get('assessment_context')
                                            ?: 'event_final'
                                    )
                                        ->replace('_', ' ')
                                        ->title();

                                    return new HtmlString(
                                        sprintf(
                                            '<div style="
                                                padding:1rem;
                                                border:1px solid #bbf7d0;
                                                border-radius:16px;
                                                background:#f0fdf4;
                                            ">
                                                <div style="
                                                    color:#15803d;
                                                    font-size:.7rem;
                                                    font-weight:900;
                                                    text-transform:uppercase;
                                                    letter-spacing:.08em;
                                                ">
                                                    Assessment to open
                                                </div>

                                                <div style="
                                                    margin-top:.5rem;
                                                    color:#071126;
                                                    font-size:1rem;
                                                    font-weight:900;
                                                ">
                                                    %s
                                                </div>

                                                <div style="
                                                    margin-top:.3rem;
                                                    color:#64748b;
                                                    font-weight:700;
                                                ">
                                                    %s · %s · %s
                                                </div>
                                            </div>',
                                            e(
                                                $reform?->title
                                                ?? 'Select a reform'
                                            ),
                                            e(
                                                $event?->name
                                                ?? 'Select an event'
                                            ),
                                            e(
                                                $contest?->name
                                                ?? 'Select a contest'
                                            ),
                                            e($context)
                                        )
                                    );
                                }
                            ),
                    ]),
            ]);
    }

    public function startAssessment()
    {
        $data = $this->form->getState();

        $event = ElectoralEvent::findOrFail(
            $data['electoral_event_id']
        );

        $contest = ElectoralContest::findOrFail(
            $data['electoral_contest_id']
        );

        if (
            (int) $event->electoral_cycle_id !==
            (int) $data['electoral_cycle_id']
        ) {
            throw ValidationException::withMessages([
                'data.electoral_event_id' =>
                    'The selected event does not belong to this electoral cycle.',
            ]);
        }

        if (
            (int) $contest->electoral_event_id !==
            (int) $event->id
        ) {
            throw ValidationException::withMessages([
                'data.electoral_contest_id' =>
                    'The selected contest does not belong to this electoral event.',
            ]);
        }

        $allowedContexts = [
            'pre_election',
            'election_day',
            'collation_results',
            'post_election',
            'event_final',
        ];

        if (
            ! in_array(
                $data['assessment_context'],
                $allowedContexts,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'data.assessment_context' =>
                    'Please select a valid assessment stage.',
            ]);
        }

        $url = ReformResource::getUrl(
            'assess',
            [
                'record' => $data['reform_id'],
            ]
        );

        $url .= '?' . http_build_query([
            'event' => $event->id,
            'contest' => $contest->id,
            'context' => $data['assessment_context'],
        ]);

        Notification::make()
            ->title('Opening event assessment')
            ->body(
                'The assessment will remain separate from the national baseline.'
            )
            ->success()
            ->send();

        return redirect()->to($url);
    }
}
