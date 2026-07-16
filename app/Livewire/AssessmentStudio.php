<?php

namespace App\Livewire;

use App\Models\AssessmentScale;
use App\Models\EvidenceType;
use App\Models\Reform;
use App\Models\ReformAssessment;
use App\Models\ReformAssessmentAnswer;
use App\Models\ReformAssessmentEvidence;
use App\Models\ReformScoringQuestion;
use App\Models\ReformScoringSection;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\AssessmentFramework;
use App\Models\ElectoralContest;
use App\Models\ElectoralEvent;
use Illuminate\Validation\ValidationException;

class AssessmentStudio extends Component
{
    use WithFileUploads;

    public Reform $reform;
    public ReformAssessment $assessment;
    public ?ElectoralEvent $electoralEvent = null;

    public ?ElectoralContest $electoralContest = null;

    public string $assessmentContext = 'baseline';

    public string $activeSection = 'legal-framework';

    public array $answers = [];

    public ?int $evidenceQuestionId = null;

    public array $evidenceForm = [
        'title' => '',
        'evidence_type_id' => null,
        'source_url' => '',
        'notes' => '',
        'verified' => false,
    ];

    public $evidenceFile = null;

    public function mount(
    int $reformId,
    ?int $eventId = null,
    ?int $contestId = null,
    string $context = 'baseline'
): void {
    $allowedContexts = [
        'baseline',
        'pre_election',
        'election_day',
        'collation_results',
        'post_election',
        'event_final',
    ];

    if (! in_array($context, $allowedContexts, true)) {
        $context = 'baseline';
    }

    $this->reform = Reform::findOrFail($reformId);
    $this->assessmentContext = $context;

    if ($eventId) {
        $this->electoralEvent = ElectoralEvent::findOrFail($eventId);
    }

    if ($contestId) {
        $this->electoralContest = ElectoralContest::with('event')
            ->findOrFail($contestId);

        if (
            $this->electoralEvent &&
            $this->electoralContest->electoral_event_id !==
            $this->electoralEvent->id
        ) {
            throw ValidationException::withMessages([
                'contest' =>
                    'The selected contest does not belong to this electoral event.',
            ]);
        }

        if (! $this->electoralEvent) {
            $this->electoralEvent = $this->electoralContest->event;
        }
    }

    if (
        $context !== 'baseline' &&
        ! $this->electoralEvent
    ) {
        throw ValidationException::withMessages([
            'event' =>
                'An electoral event is required for an event-based assessment.',
        ]);
    }

    if ($context === 'baseline') {
        $this->electoralEvent = null;
        $this->electoralContest = null;
    }

    $framework = AssessmentFramework::query()
        ->where('active', true)
        ->first();

    $baseline = null;

    if ($context !== 'baseline') {
        $baseline = ReformAssessment::query()
            ->where('reform_id', $this->reform->id)
            ->baseline()
            ->latest('updated_at')
            ->first();
    }

    $identity = [
        'reform_id' => $this->reform->id,
        'assessment_framework_id' => $framework?->id,
        'assessment_context' => $context,
        'electoral_event_id' => $this->electoralEvent?->id,
        'electoral_contest_id' => $this->electoralContest?->id,
        'status' => 'draft',
    ];

    $this->assessment = ReformAssessment::firstOrCreate(
        $identity,
        [
            'assessment_name' => $this->buildAssessmentName(),
            'assessment_period' => $this->buildAssessmentPeriod(),
            'baseline_assessment_id' => $baseline?->id,
            'observation_start_date' =>
                $this->electoralEvent?->observation_start_date,
            'observation_end_date' =>
                $this->electoralEvent?->observation_end_date,
            'assessed_by' => auth()->id(),
            'assessed_at' => now(),
        ]
    );

    $this->loadAnswers();
    $this->recalculateScores();
}

private function buildAssessmentName(): string
{
    if ($this->assessmentContext === 'baseline') {
        return $this->reform->title . ' National Baseline Assessment';
    }

    $parts = [
        $this->reform->title,
        $this->electoralEvent?->name,
    ];

    if ($this->electoralContest) {
        $parts[] = $this->electoralContest->name;
    }

    $parts[] = ucwords(
        str_replace('_', ' ', $this->assessmentContext)
    );

    return implode(' — ', array_filter($parts));
}

private function buildAssessmentPeriod(): string
{
    if ($this->electoralEvent?->election_date) {
        return $this->electoralEvent
            ->election_date
            ->format('F Y');
    }

    return now()->format('F Y');
}

    public function loadAnswers(): void
    {
        $questions = ReformScoringQuestion::where('active', true)->get();

        foreach ($questions as $question) {
            $answer = ReformAssessmentAnswer::firstOrCreate(
                [
                    'reform_assessment_id' => $this->assessment->id,
                    'reform_scoring_question_id' => $question->id,
                ],
                [
                    'reform_id' => $this->reform->id,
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

    public function setActiveSection(string $slug): void
    {
        $this->activeSection = $slug;
    }

    public function saveAnswer(int $questionId, ?int $scaleId = null): void
{
    if ($scaleId !== null) {
        $this->answers[$questionId]['assessment_scale_id'] = $scaleId;
    } else {
        $scaleId = $this->answers[$questionId]['assessment_scale_id'] ?? null;
    }

    $question = ReformScoringQuestion::findOrFail($questionId);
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
            'reform_id' => $this->reform->id,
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
    $this->reform->refresh();
}

    public function openEvidenceForm(int $questionId): void
    {
        $this->evidenceQuestionId = $questionId;

        $this->evidenceForm = [
            'title' => '',
            'evidence_type_id' => null,
            'source_url' => '',
            'notes' => '',
            'verified' => false,
        ];

        $this->evidenceFile = null;
    }

    public function cancelEvidenceForm(): void
    {
        $this->evidenceQuestionId = null;
        $this->evidenceFile = null;

        $this->resetValidation();
    }

    public function addEvidence(): void
    {
        $this->validate([
            'evidenceQuestionId' => ['required', 'integer'],
            'evidenceForm.title' => ['required', 'string', 'max:255'],
            'evidenceForm.evidence_type_id' => ['nullable', 'integer', 'exists:evidence_types,id'],
            'evidenceForm.source_url' => ['nullable', 'url', 'max:255'],
            'evidenceForm.notes' => ['nullable', 'string'],
            'evidenceForm.verified' => ['boolean'],
            'evidenceFile' => ['nullable', 'file', 'max:10240'],
        ]);

        $answer = ReformAssessmentAnswer::firstOrCreate(
            [
                'reform_assessment_id' => $this->assessment->id,
                'reform_scoring_question_id' => $this->evidenceQuestionId,
            ],
            [
                'reform_id' => $this->reform->id,
                'answer' => 'not_assessed',
                'score_awarded' => 0,
                'assessed_by' => auth()->id(),
            ]
        );

        $filePath = $this->evidenceFile
            ? $this->evidenceFile->store('assessment-evidence', 'public')
            : null;

        ReformAssessmentEvidence::create([
            'reform_assessment_answer_id' => $answer->id,
            'evidence_type_id' => $this->evidenceForm['evidence_type_id'],
            'title' => $this->evidenceForm['title'],
            'source_url' => $this->evidenceForm['source_url'] ?: null,
            'file_path' => $filePath,
            'notes' => $this->evidenceForm['notes'] ?: null,
            'verified' => (bool) $this->evidenceForm['verified'],
            'uploaded_by' => auth()->id(),
        ]);

        $this->cancelEvidenceForm();
        $this->loadAnswers();
    }

    public function deleteEvidence(int $evidenceId): void
    {
        ReformAssessmentEvidence::whereKey($evidenceId)->delete();
    }

    public function recalculateScores(): void
    {
        $sections = ReformScoringSection::with('questions')
            ->where('active', true)
            ->get();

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

        $this->reform->update([
            'overall_score' => round($overall),
        ]);

        $this->assessment->refresh();
        $this->reform->refresh();
    }

    public function getSectionsProperty(): Collection
    {
        return ReformScoringSection::with('questions')
            ->where('active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function getScalesProperty(): Collection
    {
        return AssessmentScale::where('active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function getEvidenceTypesProperty(): Collection
    {
        return EvidenceType::where('active', true)
            ->orderBy('name')
            ->get();
    }

    public function getAnswerForQuestion(int $questionId): ?ReformAssessmentAnswer
    {
        return ReformAssessmentAnswer::with(['evidence.type'])
            ->where('reform_assessment_id', $this->assessment->id)
            ->where('reform_scoring_question_id', $questionId)
            ->first();
    }

    public function getTotalQuestionsProperty(): int
    {
        return $this->sections->flatMap->questions->count();
    }

    public function getAnsweredQuestionsProperty(): int
    {
        return ReformAssessmentAnswer::where('reform_assessment_id', $this->assessment->id)
            ->whereNotNull('assessment_scale_id')
            ->count();
    }

    public function getCompletionProperty(): int
    {
        return $this->totalQuestions > 0
            ? round(($this->answeredQuestions / $this->totalQuestions) * 100)
            : 0;
    }

    public function getActiveSectionModelProperty()
    {
        return $this->sections->firstWhere('slug', $this->activeSection);
    }

    public function render()
    {
        return view('livewire.assessment-studio');
    }
}
