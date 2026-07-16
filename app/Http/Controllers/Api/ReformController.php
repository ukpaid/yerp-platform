<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReformResource;
use App\Models\Reform;
use App\Models\ReformAssessment;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ReformController extends Controller
{
    /**
     * Return the public reform listing.
     */
    public function index(Request $request)
    {
        $query = Reform::query()
            ->where('published', true)
            ->with('latestAssessment');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('featured')) {
            $query->where(
                'featured',
                $request->boolean('featured')
            );
        }

        if ($request->filled('search')) {
            $search = trim(
                (string) $request->input('search')
            );

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where(
                        'title',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'summary',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'overview',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        return ReformResource::collection(
            $query
                ->orderByDesc('overall_score')
                ->paginate(12)
        );
    }

    /**
     * Return one reform with its baseline, event assessments,
     * questions, answers and supporting evidence.
     *
     * Example:
     *
     * /api/reforms/downloadable-pvc
     *
     * /api/reforms/downloadable-pvc?assessment=7
     */
    public function show(
        Request $request,
        string $slug
    ) {
        $reform = Reform::query()
            ->with([
                'latestAssessment.answers.question.section',
                'latestAssessment.answers.scale',
                'latestAssessment.answers.evidence',

                'assessments' => function ($query) {
                    $query
                        ->with([
                            'answers.question.section',
                            'answers.scale',
                            'answers.evidence',
                            'electoralEvent.cycle',
                            'electoralContest.state',
                            'electoralContest.lga',
                        ])
                        ->orderByRaw(
                            "
                            CASE
                                WHEN assessment_context = 'baseline'
                                THEN 0
                                ELSE 1
                            END
                            "
                        )
                        ->orderBy('observation_start_date')
                        ->orderBy('created_at');
                },

                'updates',
                'timelines',
                'documents',
                'recommendations',
                'reports.state',
                'reports.lga',
            ])
            ->where('slug', $slug)
            ->where('published', true)
            ->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | Select the assessment to display
        |--------------------------------------------------------------------------
        |
        | If an assessment ID is provided, use it only when it belongs
        | to this reform. Otherwise, use the permanent national baseline.
        |
        */

        $requestedAssessmentId = $request->integer(
            'assessment'
        );

        $assessment = null;

        if ($requestedAssessmentId) {
            $assessment = $reform->assessments
                ->firstWhere(
                    'id',
                    $requestedAssessmentId
                );
        }

        if (! $assessment) {
            $assessment = $reform->assessments
                ->first(
                    fn (ReformAssessment $item): bool =>
                        $item->assessment_context ===
                            'baseline' &&
                        $item->electoral_event_id === null &&
                        $item->electoral_contest_id === null
                );
        }

        if (! $assessment) {
            $assessment = $reform->latestAssessment;
        }

        /*
        |--------------------------------------------------------------------------
        | Build the selected assessment sections
        |--------------------------------------------------------------------------
        */

        $assessmentSections = $this
            ->buildAssessmentSections(
                $assessment
            );

        /*
        |--------------------------------------------------------------------------
        | Build assessment history
        |--------------------------------------------------------------------------
        */

        $assessmentHistory = $reform
            ->assessments
            ->map(
                fn (ReformAssessment $item): array =>
                    $this->formatAssessmentHistoryItem(
                        $item,
                        $assessment?->id
                    )
            )
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Comparison with baseline
        |--------------------------------------------------------------------------
        */

        $baselineAssessment = $reform
            ->assessments
            ->first(
                fn (ReformAssessment $item): bool =>
                    $item->assessment_context ===
                        'baseline' &&
                    $item->electoral_event_id === null &&
                    $item->electoral_contest_id === null
            );

        $comparison = $this->buildComparison(
            $baselineAssessment,
            $assessment
        );

        /*
        |--------------------------------------------------------------------------
        | Related reforms
        |--------------------------------------------------------------------------
        */

        $relatedReforms = Reform::query()
            ->with('latestAssessment')
            ->where('published', true)
            ->where('id', '!=', $reform->id)
            ->where('category', $reform->category)
            ->take(5)
            ->get();

        return response()->json([
            'reform' => [
                'id' => $reform->id,
                'title' => $reform->title,
                'slug' => $reform->slug,
                'category' => $reform->category,
                'status' => $reform->status,
                'priority' => $reform->priority,
                'summary' => $reform->summary,
                'overview' => $reform->overview,
                'what_changed' => $reform->what_changed,
                'why_it_matters' => $reform->why_it_matters,
                'youth_impact' => $reform->youth_impact,
                'yerp_position' => $reform->yerp_position,

                'updated_at' => $reform->updated_at
                    ?->format('M d, Y'),
            ],

            /*
            |--------------------------------------------------------------------------
            | Currently selected assessment
            |--------------------------------------------------------------------------
            */

            'assessment' => $this
                ->formatAssessment(
                    $assessment
                ),

            /*
            |--------------------------------------------------------------------------
            | Every baseline and event assessment for this reform
            |--------------------------------------------------------------------------
            */

            'assessment_history' =>
                $assessmentHistory,

            /*
            |--------------------------------------------------------------------------
            | Baseline versus selected assessment
            |--------------------------------------------------------------------------
            */

            'assessment_comparison' =>
                $comparison,

            /*
            |--------------------------------------------------------------------------
            | Questions, answers and evidence for selected assessment
            |--------------------------------------------------------------------------
            */

            'assessment_sections' =>
                $assessmentSections,

            /*
            |--------------------------------------------------------------------------
            | Counts
            |--------------------------------------------------------------------------
            */

            'counts' => [
                'updates' =>
                    $reform->updates->count(),

                'timeline' =>
                    $reform->timelines->count(),

                'documents' =>
                    $reform->documents->count(),

                'recommendations' =>
                    $reform->recommendations->count(),

                'reports' =>
                    $reform->reports->count(),

                'assessment_history' =>
                    $assessmentHistory->count(),

                'assessment_sections' =>
                    $assessmentSections->count(),

                'assessment_questions' =>
                    $assessmentSections->sum(
                        'indicator_count'
                    ),

                'assessment_assessed_questions' =>
                    $assessmentSections->sum(
                        'assessed_count'
                    ),

                'assessment_evidence' =>
                    $assessmentSections->sum(
                        function (array $section): int {
                            return collect(
                                $section['questions']
                            )->sum(
                                'evidence_count'
                            );
                        }
                    ),

                'assessment_verified_evidence' =>
                    $assessmentSections->sum(
                        function (array $section): int {
                            return collect(
                                $section['questions']
                            )->sum(
                                'verified_evidence_count'
                            );
                        }
                    ),
            ],

            'updates' =>
                $reform->updates,

            'timeline' =>
                $reform->timelines,

            'documents' =>
                $reform->documents,

            'recommendations' =>
                $reform->recommendations,

            'citizen_reports' =>
                $reform->reports
                    ->map(function ($report): array {
                        return [
                            'reference' =>
                                $report->reference,

                            'category' =>
                                $report->category,

                            'severity' =>
                                $report->severity,

                            'status' =>
                                $report->status,

                            'verification_status' =>
                                $report
                                    ->verification_status,

                            'state_id' =>
                                $report->state_id,

                            'state_name' =>
                                $report->state?->name,

                            'lga_id' =>
                                $report->lga_id,

                            'lga_name' =>
                                $report->lga?->name,

                            'ward' =>
                                $report->ward,

                            'polling_unit' =>
                                $report->polling_unit,

                            'description' =>
                                $report->description,

                            'incident_date' =>
                                $report->incident_date,

                            'people_affected' =>
                                $report->people_affected,

                            'created_at' =>
                                $report->created_at,
                        ];
                    })
                    ->values(),

            'related_reforms' =>
                $relatedReforms
                    ->map(function ($item): array {
                        return [
                            'title' =>
                                $item->title,

                            'slug' =>
                                $item->slug,

                            'status' =>
                                $item->status,

                            'score' => round(
                                $item
                                    ->latestAssessment
                                    ?->overall_score
                                ?? 0,
                                1
                            ),
                        ];
                    })
                    ->values(),
        ]);
    }

    /**
     * Convert one assessment into the primary public format.
     */
    private function formatAssessment(
        ?ReformAssessment $assessment
    ): array {
        if (! $assessment) {
            return [
                'id' => null,
                'name' => null,
                'label' => 'Not Assessed',
                'context' => null,
                'period' => null,
                'status' => null,

                'event_id' => null,
                'event_name' => null,
                'event_date' => null,

                'contest_id' => null,
                'contest_name' => null,

                'overall_score' => 0,
                'legal_score' => 0,
                'administrative_score' => 0,
                'communication_score' => 0,
                'operational_score' => 0,
                'transparency_score' => 0,

                'answered_questions' => 0,
                'total_questions' => 0,
                'completion_percentage' => 0,

                'assessed_at' => null,
                'verified_at' => null,
                'published_at' => null,
            ];
        }

        return [
            'id' => $assessment->id,

            'name' =>
                $assessment->assessment_name,

            'label' =>
                $this->assessmentLabel(
                    $assessment
                ),

            'context' =>
                $assessment->assessment_context,

            'period' =>
                $assessment->assessment_period,

            'status' =>
                $assessment->status,

            'event_id' =>
                $assessment->electoral_event_id,

            'event_name' =>
                $assessment->electoralEvent?->name,

            'event_date' =>
                $assessment
                    ->electoralEvent
                    ?->election_date
                    ?->format('M d, Y'),

            'cycle_id' =>
                $assessment
                    ->electoralEvent
                    ?->electoral_cycle_id,

            'cycle_name' =>
                $assessment
                    ->electoralEvent
                    ?->cycle
                    ?->name,

            'contest_id' =>
                $assessment->electoral_contest_id,

            'contest_name' =>
                $assessment
                    ->electoralContest
                    ?->name,

            'state_name' =>
                $assessment
                    ->electoralContest
                    ?->state
                    ?->name,

            'overall_score' => round(
                (float) $assessment->overall_score,
                1
            ),

            'legal_score' => round(
                (float) $assessment->legal_score,
                1
            ),

            'administrative_score' => round(
                (float) $assessment
                    ->administrative_score,
                1
            ),

            'communication_score' => round(
                (float) $assessment
                    ->communication_score,
                1
            ),

            'operational_score' => round(
                (float) $assessment
                    ->operational_score,
                1
            ),

            'transparency_score' => round(
                (float) $assessment
                    ->transparency_score,
                1
            ),

            'answered_questions' =>
                $assessment->answered_questions,

            'total_questions' =>
                $assessment->total_questions,

            'completion_percentage' => round(
                (float) $assessment
                    ->completion_percentage,
                1
            ),

            'observation_start_date' =>
                $assessment
                    ->observation_start_date
                    ?->format('M d, Y'),

            'observation_end_date' =>
                $assessment
                    ->observation_end_date
                    ?->format('M d, Y'),

            'assessed_at' =>
                $assessment
                    ->assessed_at
                    ?->format('M d, Y'),

            'verified_at' =>
                $assessment
                    ->verified_at
                    ?->format('M d, Y'),

            'approved_at' =>
                $assessment
                    ->approved_at
                    ?->format('M d, Y'),

            'published_at' =>
                $assessment
                    ->published_at
                    ?->format('M d, Y'),

            'updated_at' =>
                $assessment
                    ->updated_at
                    ?->format('M d, Y'),
        ];
    }

    /**
     * Create the compact assessment-history record used by
     * the selector and implementation-history interface.
     */
    private function formatAssessmentHistoryItem(
        ReformAssessment $assessment,
        ?int $selectedAssessmentId = null
    ): array {
        return [
            'id' => $assessment->id,

            'selected' =>
                $assessment->id ===
                $selectedAssessmentId,

            'context' =>
                $assessment->assessment_context,

            'type' =>
                $assessment->assessment_context ===
                    'baseline'
                    ? 'baseline'
                    : 'event',

            'label' =>
                $this->assessmentLabel(
                    $assessment
                ),

            'name' =>
                $assessment->assessment_name,

            'period' =>
                $assessment->assessment_period,

            'status' =>
                $assessment->status,

            'event_id' =>
                $assessment->electoral_event_id,

            'event_name' =>
                $assessment->electoralEvent?->name,

            'event_date' =>
                $assessment
                    ->electoralEvent
                    ?->election_date
                    ?->format('Y-m-d'),

            'contest_id' =>
                $assessment->electoral_contest_id,

            'contest_name' =>
                $assessment
                    ->electoralContest
                    ?->name,

            'state_name' =>
                $assessment
                    ->electoralContest
                    ?->state
                    ?->name,

            'overall_score' => round(
                (float) $assessment->overall_score,
                1
            ),

            'legal_score' => round(
                (float) $assessment->legal_score,
                1
            ),

            'administrative_score' => round(
                (float) $assessment
                    ->administrative_score,
                1
            ),

            'communication_score' => round(
                (float) $assessment
                    ->communication_score,
                1
            ),

            'operational_score' => round(
                (float) $assessment
                    ->operational_score,
                1
            ),

            'transparency_score' => round(
                (float) $assessment
                    ->transparency_score,
                1
            ),

            'answered_questions' =>
                $assessment->answered_questions,

            'total_questions' =>
                $assessment->total_questions,

            'completion_percentage' => round(
                (float) $assessment
                    ->completion_percentage,
                1
            ),

            'updated_at' =>
                $assessment
                    ->updated_at
                    ?->format('M d, Y'),
        ];
    }

    /**
     * Build a comparison between the selected assessment
     * and the permanent national baseline.
     */
    private function buildComparison(
        ?ReformAssessment $baseline,
        ?ReformAssessment $selected
    ): array {
        if (! $baseline || ! $selected) {
            return [
                'available' => false,
                'baseline_assessment_id' =>
                    $baseline?->id,

                'selected_assessment_id' =>
                    $selected?->id,

                'overall_difference' => 0,
                'dimensions' => [],
            ];
        }

        $dimensions = [
            'legal' => [
                'label' => 'Legal Framework',
                'baseline' => round(
                    (float) $baseline->legal_score,
                    1
                ),
                'selected' => round(
                    (float) $selected->legal_score,
                    1
                ),
            ],

            'administrative' => [
                'label' =>
                    'Administrative Readiness',

                'baseline' => round(
                    (float) $baseline
                        ->administrative_score,
                    1
                ),

                'selected' => round(
                    (float) $selected
                        ->administrative_score,
                    1
                ),
            ],

            'communication' => [
                'label' =>
                    'Public Communication',

                'baseline' => round(
                    (float) $baseline
                        ->communication_score,
                    1
                ),

                'selected' => round(
                    (float) $selected
                        ->communication_score,
                    1
                ),
            ],

            'operational' => [
                'label' =>
                    'Operational Evidence',

                'baseline' => round(
                    (float) $baseline
                        ->operational_score,
                    1
                ),

                'selected' => round(
                    (float) $selected
                        ->operational_score,
                    1
                ),
            ],

            'transparency' => [
                'label' =>
                    'Transparency & Accountability',

                'baseline' => round(
                    (float) $baseline
                        ->transparency_score,
                    1
                ),

                'selected' => round(
                    (float) $selected
                        ->transparency_score,
                    1
                ),
            ],
        ];

        foreach ($dimensions as $key => $dimension) {
            $dimensions[$key]['difference'] = round(
                $dimension['selected'] -
                    $dimension['baseline'],
                1
            );
        }

        return [
            'available' =>
                $baseline->id !== $selected->id,

            'baseline_assessment_id' =>
                $baseline->id,

            'selected_assessment_id' =>
                $selected->id,

            'baseline_label' =>
                $this->assessmentLabel(
                    $baseline
                ),

            'selected_label' =>
                $this->assessmentLabel(
                    $selected
                ),

            'baseline_score' => round(
                (float) $baseline->overall_score,
                1
            ),

            'selected_score' => round(
                (float) $selected->overall_score,
                1
            ),

            'overall_difference' => round(
                (float) $selected->overall_score -
                    (float) $baseline->overall_score,
                1
            ),

            'dimensions' => $dimensions,
        ];
    }

    /**
     * Convert assessment answers into grouped public sections.
     */
    private function buildAssessmentSections(
        ?ReformAssessment $assessment
    ): Collection {
        if (! $assessment) {
            return collect();
        }

        return $assessment
            ->answers
            ->filter(
                fn ($answer): bool =>
                    $answer->question !== null &&
                    $answer->question->section !== null
            )
            ->groupBy(
                fn ($answer) =>
                    $answer->question->section->id
            )
            ->map(function ($answers): array {
                $firstAnswer = $answers->first();
                $section = $firstAnswer
                    ->question
                    ->section;

                $sectionMaximum = round(
                    $answers->sum(
                        fn ($answer): float =>
                            (float) (
                                $answer
                                    ->question
                                    ->max_score
                                ?? 0
                            )
                    ),
                    2
                );

                $sectionScore = round(
                    $answers->sum(
                        fn ($answer): float =>
                            (float) (
                                $answer
                                    ->score_awarded
                                ?? 0
                            )
                    ),
                    2
                );

                $assessedCount = $answers
                    ->filter(
                        fn ($answer): bool =>
                            $answer->answer !== null &&
                            $answer->answer !==
                                'not_assessed'
                    )
                    ->count();

                $verifiedEvidenceCount =
                    $answers->sum(
                        function ($answer): int {
                            return $answer
                                ->evidence
                                ->where(
                                    'verified',
                                    true
                                )
                                ->count();
                        }
                    );

                return [
                    'id' => $section->id,
                    'name' => $section->name,
                    'slug' => $section->slug,

                    'description' =>
                        $section->description
                        ?? null,

                    'sort_order' =>
                        $section->sort_order
                        ?? 0,

                    'score' =>
                        $sectionScore,

                    'maximum_score' =>
                        $sectionMaximum,

                    'percentage' =>
                        $sectionMaximum > 0
                            ? round(
                                (
                                    $sectionScore /
                                    $sectionMaximum
                                ) * 100,
                                1
                            )
                            : 0,

                    'indicator_count' =>
                        $answers->count(),

                    'assessed_count' =>
                        $assessedCount,

                    'completion_percentage' =>
                        $answers->count() > 0
                            ? round(
                                (
                                    $assessedCount /
                                    $answers->count()
                                ) * 100,
                                1
                            )
                            : 0,

                    'verified_evidence_count' =>
                        $verifiedEvidenceCount,

                    'questions' =>
                        $answers
                            ->sortBy(
                                fn ($answer) =>
                                    $answer
                                        ->question
                                        ->sort_order
                                    ?? $answer
                                        ->question
                                        ->id
                            )
                            ->values()
                            ->map(
                                fn ($answer): array =>
                                    $this
                                        ->formatAssessmentQuestion(
                                            $answer
                                        )
                            )
                            ->values(),
                ];
            })
            ->sortBy('sort_order')
            ->values();
    }

    /**
     * Format one assessment question and its evidence.
     */
    private function formatAssessmentQuestion(
        $answer
    ): array {
        $question = $answer->question;
        $scale = $answer->scale;

        return [
            'id' =>
                $question->id,

            'question' =>
                $question->question,

            'description' =>
                $question->description
                ?? null,

            'guidance' =>
                $question->guidance
                ?? null,

            'sort_order' =>
                $question->sort_order
                ?? 0,

            'answer' =>
                $answer->answer,

            'answer_label' =>
                $scale?->label
                ?? $this->formatAssessmentAnswer(
                    $answer->answer
                ),

            'percentage' =>
                $scale
                    ? (float) $scale->percentage
                    : 0,

            'excluded' => (bool) (
                $scale?->excluded
                ?? false
            ),

            'score_awarded' => round(
                (float) $answer->score_awarded,
                2
            ),

            'maximum_score' => round(
                (float) (
                    $question->max_score
                    ?? 0
                ),
                2
            ),

            'comments' =>
                $answer->comments,

            'assessed_at' =>
                $answer->assessed_at
                    ?->format('M d, Y'),

            'evidence_count' =>
                $answer->evidence->count(),

            'verified_evidence_count' =>
                $answer
                    ->evidence
                    ->where(
                        'verified',
                        true
                    )
                    ->count(),

            'evidence' =>
                $answer
                    ->evidence
                    ->map(
                        function ($evidence): array {
                            return [
                                'id' =>
                                    $evidence->id,

                                'title' =>
                                    $evidence->title,

                                'evidence_type_id' =>
                                    $evidence
                                        ->evidence_type_id,

                                'source_url' =>
                                    $evidence
                                        ->source_url,

                                'file_url' =>
                                    $evidence->file_path
                                        ? Storage::disk(
                                            'public'
                                        )->url(
                                            $evidence
                                                ->file_path
                                        )
                                        : null,

                                'notes' =>
                                    $evidence->notes,

                                'verified' => (bool) (
                                    $evidence->verified
                                ),

                                'created_at' =>
                                    $evidence
                                        ->created_at
                                        ?->format(
                                            'M d, Y'
                                        ),
                            ];
                        }
                    )
                    ->values(),
        ];
    }

    /**
     * Build the public assessment selector label.
     */
    private function assessmentLabel(
        ReformAssessment $assessment
    ): string {
        if (
            $assessment->assessment_context ===
                'baseline' ||
            $assessment->electoral_event_id === null
        ) {
            return 'National Baseline';
        }

        return $assessment
            ->electoralEvent
            ?->name
            ?? $assessment->assessment_name
            ?? 'Electoral Event Assessment';
    }

    /**
     * Convert stored answer keys into readable labels.
     */
    private function formatAssessmentAnswer(
        ?string $answer
    ): string {
        return match ($answer) {
            'fully_achieved' =>
                'Fully Achieved',

            'mostly_achieved' =>
                'Mostly Achieved',

            'partially_achieved' =>
                'Partially Achieved',

            'minimally_achieved' =>
                'Minimally Achieved',

            'not_achieved' =>
                'Not Achieved',

            'not_applicable' =>
                'Not Applicable',

            'not_assessed', null =>
                'Not Assessed',

            default => ucwords(
                str_replace(
                    '_',
                    ' ',
                    $answer
                )
            ),
        };
    }
}
