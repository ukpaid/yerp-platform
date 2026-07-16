<?php

namespace App\Filament\Resources\ReformResource\Pages;

use App\Filament\Resources\ReformResource;
use App\Models\AssessmentFramework;
use App\Models\AssessmentScale;
use App\Models\ReformAssessment;
use App\Models\ReformAssessmentAnswer;
use App\Models\ReformScoringSection;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;

class AssessReform extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ReformResource::class;

    protected static string $view = 'filament.resources.reform-resource.pages.assess-reform';

    public ?ReformAssessment $assessment = null;

    public array $answers = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $framework = AssessmentFramework::where('active', true)->first();

        $this->assessment = ReformAssessment::firstOrCreate(
            [
                'reform_id' => $this->record->id,
                'assessment_framework_id' => $framework?->id,
                'status' => 'draft',
            ],
            [
                'assessment_name' => $this->record->title . ' Assessment',
                'assessment_period' => now()->format('F Y'),
                'assessed_by' => auth()->id(),
                'assessed_at' => now(),
            ]
        );

        foreach (ReformScoringSection::with('questions')->where('active', true)->orderBy('sort_order')->get() as $section) {
            foreach ($section->questions as $question) {
                $answer = ReformAssessmentAnswer::firstOrCreate(
                    [
                        'reform_assessment_id' => $this->assessment->id,
                        'reform_scoring_question_id' => $question->id,
                    ],
                    [
                        'reform_id' => $this->record->id,
                        'answer' => 'not_assessed',
                        'score_awarded' => 0,
                        'assessed_by' => auth()->id(),
                    ]
                );

                $this->answers[$question->id] = [
                    'assessment_scale_id' => $answer->assessment_scale_id,
                    'comments' => $answer->comments,
                ];
            }
        }
    }

    public function saveAnswer(int $questionId, ?int $scaleId = null): void
{
    if ($scaleId !== null) {
        $this->answers[$questionId]['assessment_scale_id'] = $scaleId;
    } else {
        $scaleId = $this->answers[$questionId]['assessment_scale_id'] ?? null;
    }

    $question = \App\Models\ReformScoringQuestion::findOrFail($questionId);
    $scale = $scaleId ? AssessmentScale::findOrFail($scaleId) : null;

    $score = $scale && ! $scale->excluded
        ? round(
            (float) $question->max_score *
            ((float) $scale->percentage / 100),
            2
        )
        : 0;

    ReformAssessmentAnswer::updateOrCreate(
        [
            'reform_assessment_id' => $this->assessment->id,
            'reform_scoring_question_id' => $questionId,
        ],
        [
            'reform_id' => $this->record->id,
            'assessment_scale_id' => $scale?->id,
            'answer' => $scale?->value ?? 'not_assessed',
            'score_awarded' => $score,
            'comments' => $this->answers[$questionId]['comments'] ?? null,
            'assessed_by' => auth()->id(),
            'assessed_at' => now(),
        ]
    );

    $this->recalculateScores();

    $this->assessment->refresh();
    $this->record->refresh();

    Notification::make()
        ->title('Assessment saved')
        ->success()
        ->send();
}

    public function recalculateScores(): void
    {
        $sections = ReformScoringSection::with('questions')->where('active', true)->get();

        $scores = [
            'legal_score' => 0,
            'administrative_score' => 0,
            'communication_score' => 0,
            'operational_score' => 0,
            'transparency_score' => 0,
        ];

        foreach ($sections as $section) {
            $sectionScore = ReformAssessmentAnswer::where('reform_assessment_id', $this->assessment->id)
                ->whereIn('reform_scoring_question_id', $section->questions->pluck('id'))
                ->sum('score_awarded');

            $key = match ($section->slug) {
                'legal-framework' => 'legal_score',
                'administrative-readiness' => 'administrative_score',
                'public-communication' => 'communication_score',
                'operational-evidence' => 'operational_score',
                'transparency-accountability' => 'transparency_score',
                default => null,
            };

            if ($key) {
                $scores[$key] = $sectionScore;
            }
        }

        $overall = array_sum($scores);

        $this->assessment->update([
            ...$scores,
            'overall_score' => $overall,
        ]);

        $this->record->update([
            'overall_score' => round($overall),
        ]);
    }

    public function getTitle(): string
    {
        return 'Assess ' . $this->record->title;
    }
}
