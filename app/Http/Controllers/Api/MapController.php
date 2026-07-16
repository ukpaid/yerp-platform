<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CitizenReport;
use App\Models\Lga;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapController extends Controller
{
    public function index(Request $request)
    {
        $stateId = $request->integer('state_id');
        $lgaId = $request->integer('lga_id');

        $states = $this->buildStateStatistics();
        $lgas = collect();
        $selectedState = null;
        $selectedLga = null;

        if ($stateId) {
            $selectedState = State::query()
                ->find($stateId);

            if ($selectedState) {
                $lgas = $this->buildLgaStatistics(
                    $selectedState->id
                );
            }
        }

        if ($lgaId) {
            $selectedLga = Lga::query()
                ->with('state')
                ->find($lgaId);

            if (
                $selectedLga &&
                ! $selectedState
            ) {
                $selectedState =
                    $selectedLga->state;

                $lgas = $this->buildLgaStatistics(
                    $selectedLga->state_id
                );
            }
        }

        $reportsQuery = CitizenReport::query()
            ->with(['state', 'lga'])
            ->where(
                'verification_status',
                'verified'
            );

        if ($stateId) {
            $reportsQuery->where(
                'state_id',
                $stateId
            );
        }

        if ($lgaId) {
            $reportsQuery->where(
                'lga_id',
                $lgaId
            );
        }

        $reports = $reportsQuery
            ->latest()
            ->take(100)
            ->get()
            ->map(function (
                CitizenReport $report
            ) {
                return [
                    'reference' =>
                        $report->reference,

                    'state_id' =>
                        $report->state_id,

                    'state_name' =>
                        $report->state?->name,

                    'lga_id' =>
                        $report->lga_id,

                    'lga_name' =>
                        $report->lga?->name,

                    'category' =>
                        $report->category,

                    'severity' =>
                        $report->severity,

                    'status' =>
                        $report->status,

                    'verification_status' =>
                        $report->verification_status,

                    'description' =>
                        $report->description,

                    'incident_date' =>
                        $report->incident_date,

                    'created_at' =>
                        $report->created_at,
                ];
            });

        $categories = CitizenReport::query()
            ->select(
                'category',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'view' => $selectedState
                ? 'lga'
                : 'state',

            'selected_state' => $selectedState
                ? [
                    'id' => $selectedState->id,
                    'name' => $selectedState->name,
                ]
                : null,

            'selected_lga' => $selectedLga
                ? [
                    'id' => $selectedLga->id,
                    'name' => $selectedLga->name,
                    'state_id' =>
                        $selectedLga->state_id,
                ]
                : null,

            'summary' => [
                'total_reports' =>
                    CitizenReport::count(),

                'verified_reports' =>
                    CitizenReport::where(
                        'verification_status',
                        'verified'
                    )->count(),

                'pending_reports' =>
                    CitizenReport::where(
                        'verification_status',
                        'pending_review'
                    )->count(),

                'states_reporting' =>
                    CitizenReport::whereNotNull(
                        'state_id'
                    )
                        ->distinct('state_id')
                        ->count('state_id'),
            ],

            'states' => $states,
            'lgas' => $lgas,
            'categories' => $categories,
            'reports' => $reports,
        ]);
    }

    private function buildStateStatistics()
    {
        return CitizenReport::query()
            ->leftJoin(
                'states',
                'citizen_reports.state_id',
                '=',
                'states.id'
            )
            ->selectRaw("
                citizen_reports.state_id,
                COALESCE(
                    states.name,
                    'Unknown'
                ) as state_name,
                COUNT(*) as total,
                SUM(
                    CASE
                        WHEN citizen_reports.verification_status = 'verified'
                        THEN 1
                        ELSE 0
                    END
                ) as verified,
                SUM(
                    CASE
                        WHEN citizen_reports.verification_status = 'pending_review'
                        THEN 1
                        ELSE 0
                    END
                ) as pending,
                SUM(
                    CASE
                        WHEN citizen_reports.severity = 'critical'
                        THEN 1
                        ELSE 0
                    END
                ) as critical,
                SUM(
                    CASE
                        WHEN citizen_reports.severity = 'high'
                        THEN 1
                        ELSE 0
                    END
                ) as high,
                SUM(
                    CASE
                        WHEN citizen_reports.severity = 'medium'
                        THEN 1
                        ELSE 0
                    END
                ) as medium,
                SUM(
                    CASE
                        WHEN citizen_reports.severity = 'low'
                        THEN 1
                        ELSE 0
                    END
                ) as low
            ")
            ->groupBy(
                'citizen_reports.state_id',
                'states.name'
            )
            ->orderByDesc('total')
            ->get();
    }

    private function buildLgaStatistics(
        int $stateId
    ) {
        $reportTotals = CitizenReport::query()
            ->where('state_id', $stateId)
            ->whereNotNull('lga_id')
            ->selectRaw("
                lga_id,
                COUNT(*) as total,
                SUM(
                    CASE
                        WHEN verification_status = 'verified'
                        THEN 1
                        ELSE 0
                    END
                ) as verified,
                SUM(
                    CASE
                        WHEN verification_status = 'pending_review'
                        THEN 1
                        ELSE 0
                    END
                ) as pending,
                SUM(
                    CASE
                        WHEN severity = 'critical'
                        THEN 1
                        ELSE 0
                    END
                ) as critical,
                SUM(
                    CASE
                        WHEN severity = 'high'
                        THEN 1
                        ELSE 0
                    END
                ) as high,
                SUM(
                    CASE
                        WHEN severity = 'medium'
                        THEN 1
                        ELSE 0
                    END
                ) as medium,
                SUM(
                    CASE
                        WHEN severity = 'low'
                        THEN 1
                        ELSE 0
                    END
                ) as low
            ")
            ->groupBy('lga_id')
            ->get()
            ->keyBy('lga_id');

        return Lga::query()
            ->where('state_id', $stateId)
            ->orderBy('name')
            ->get()
            ->map(function (
                Lga $lga
            ) use ($reportTotals) {
                $stats = $reportTotals->get(
                    $lga->id
                );

                return [
                    'lga_id' => $lga->id,
                    'state_id' => $lga->state_id,
                    'lga_name' => $lga->name,
                    'code' => $lga->code,
                    'latitude' => $lga->latitude,
                    'longitude' => $lga->longitude,
                    'total' => (int) (
                        $stats?->total ?? 0
                    ),
                    'verified' => (int) (
                        $stats?->verified ?? 0
                    ),
                    'pending' => (int) (
                        $stats?->pending ?? 0
                    ),
                    'critical' => (int) (
                        $stats?->critical ?? 0
                    ),
                    'high' => (int) (
                        $stats?->high ?? 0
                    ),
                    'medium' => (int) (
                        $stats?->medium ?? 0
                    ),
                    'low' => (int) (
                        $stats?->low ?? 0
                    ),
                ];
            });
    }
}
