<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CitizenReportResource;
use App\Http\Resources\ReformResource;
use App\Models\CitizenReport;
use App\Models\Reform;
use App\Models\ReformAssessment;
use Illuminate\Support\Facades\DB;
use App\Models\ElectoralEvent;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        $latestAssessments = ReformAssessment::query()
            ->select('reform_assessments.*')
            ->joinSub(
                ReformAssessment::query()
                    ->select('reform_id', DB::raw('MAX(id) as latest_id'))
                    ->groupBy('reform_id'),
                'latest',
                fn ($join) => $join->on('reform_assessments.id', '=', 'latest.latest_id')
            );

        $assessmentAverages = \App\Models\ReformAssessment::query()
            ->selectRaw('
                AVG(overall_score) as overall_score,
                AVG(legal_score) as legal_score,
                AVG(administrative_score) as administrative_score,
                AVG(communication_score) as communication_score,
                AVG(operational_score) as operational_score,
                AVG(transparency_score) as transparency_score
            ')
            ->first();

        return response()->json([
            'stats' => [
                'overall_score' => round((clone $latestAssessments)->avg('overall_score') ?? 0, 1),
                'total_reforms' => Reform::count(),
                'implemented' => Reform::where('status', 'Implemented')->count(),
                'in_progress' => Reform::where('status', 'In Progress')->count(),
                'delayed' => Reform::where('status', 'Delayed')->count(),
                'not_started' => Reform::where('status', 'Not Started')->count(),
                'citizen_reports' => CitizenReport::count(),
                'verified_reports' => CitizenReport::where('verification_status', 'verified')->count(),
                'pending_reports' => CitizenReport::where('verification_status', 'pending_review')->count(),
            ],
            'assessment_breakdown' => [
                'overall_score' => round($assessmentAverages->overall_score ?? 0, 1),
                'legal_score' => round($assessmentAverages->legal_score ?? 0, 1),
                'administrative_score' => round($assessmentAverages->administrative_score ?? 0, 1),
                'communication_score' => round($assessmentAverages->communication_score ?? 0, 1),
                'operational_score' => round($assessmentAverages->operational_score ?? 0, 1),
                'transparency_score' => round($assessmentAverages->transparency_score ?? 0, 1),
            ],

            'featured_reforms' => ReformResource::collection(
                Reform::with('latestAssessment')
                    ->where('published', true)
                    ->where('featured', true)
                    ->latest()
                    ->take(6)
                    ->get()
            ),

            'latest_reports' => CitizenReportResource::collection(
               CitizenReport::query()
                    ->with(['state', 'lga'])
                    ->where('verification_status', 'verified')
                    ->latest('created_at')
                    ->take(4)
                    ->get()
            ),

            'charts' => [
                'reform_status' => Reform::select('status', DB::raw('COUNT(*) as total'))
                    ->groupBy('status')
                    ->get(),

                'reports_by_category' => CitizenReport::select('category', DB::raw('COUNT(*) as total'))
                    ->groupBy('category')
                    ->orderByDesc('total')
                    ->get(),

                'reports_by_severity' => CitizenReport::select('severity', DB::raw('COUNT(*) as total'))
                    ->groupBy('severity')
                    ->get(),
                'reports_by_state' => CitizenReport::query()
                    ->leftJoin('states', 'citizen_reports.state_id', '=', 'states.id')
                    ->selectRaw("
                        citizen_reports.state_id,
                        COALESCE(states.name, 'Unknown') as state_name,
                        COUNT(*) as total
                    ")
                    ->groupBy('citizen_reports.state_id', 'states.name')
                    ->orderByDesc('total')
                    ->get(),
              'reform_event_trend' => $this->buildReformEventTrend(),
              ],
        ]);
    }

    private function buildReformEventTrend(): Collection
{
    /*
    |--------------------------------------------------------------------------
    | National baseline
    |--------------------------------------------------------------------------
    |
    | We calculate the average baseline score across reforms that have
    | a national baseline assessment.
    |
    */

    $baselineAssessments = ReformAssessment::query()
        ->where('assessment_context', 'baseline')
        ->whereNull('electoral_event_id')
        ->whereNull('electoral_contest_id')
        ->get();

    $baselineScore = $baselineAssessments->count() > 0
        ? round(
            (float) $baselineAssessments->avg('overall_score'),
            1
        )
        : null;

    $trend = collect();

    if ($baselineScore !== null) {
        $trend->push([
            'assessment_type' => 'baseline',
            'event_id' => null,
            'label' => 'National Baseline',
            'short_label' => 'Baseline',
            'score' => $baselineScore,
            'election_date' => null,
            'assessments_count' => $baselineAssessments->count(),
            'status' => 'assessed',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Electoral-event assessments
    |--------------------------------------------------------------------------
    |
    | Each electoral event becomes one point on the chart. Where several
    | reforms have been assessed during one event, we use their average.
    |
    */

    $eventAssessments = ReformAssessment::query()
        ->with('electoralEvent')
        ->where('assessment_context', 'event_final')
        ->whereNotNull('electoral_event_id')
        ->get()
        ->groupBy('electoral_event_id');

    $eventAssessments
        ->map(function ($assessments) {
            $firstAssessment = $assessments->first();
            $event = $firstAssessment?->electoralEvent;

            if (! $event) {
                return null;
            }

            return [
                'assessment_type' => 'event',
                'event_id' => $event->id,
                'label' => $event->name,
                'short_label' => $this->shortElectionLabel(
                    $event->name,
                    $event->election_date?->format('Y')
                ),
                'score' => round(
                    (float) $assessments->avg('overall_score'),
                    1
                ),
                'election_date' => $event->election_date
                    ?->format('Y-m-d'),
                'assessments_count' => $assessments->count(),
                'status' => 'assessed',
            ];
        })
        ->filter()
        ->sortBy('election_date')
        ->each(function (array $item) use ($trend) {
            $trend->push($item);
        });

    return $trend->values();
}
private function shortElectionLabel(
    string $eventName,
    ?string $year = null
): string {
    $name = trim($eventName);

    /*
     * Ekiti State Governorship Election 2026
     * becomes:
     * Ekiti 2026
     */

    $name = preg_replace(
        '/\bState\b/i',
        '',
        $name
    );

    $name = preg_replace(
        '/\bGovernorship\b/i',
        '',
        $name
    );

    $name = preg_replace(
        '/\bGeneral Election\b/i',
        'General',
        $name
    );

    $name = preg_replace(
        '/\bElection\b/i',
        '',
        $name
    );

    if ($year) {
        $name = preg_replace(
            '/\b' . preg_quote($year, '/') . '\b/',
            '',
            $name
        );
    }

    $name = trim(
        preg_replace('/\s+/', ' ', $name)
    );

    if ($year) {
        return trim($name . ' ' . $year);
    }

    return $name ?: 'Electoral Event';
}

}
