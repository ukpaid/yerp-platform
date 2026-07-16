<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CitizenReport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CitizenReportController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'reform_id' => ['nullable', 'exists:reforms,id'],
            'state_id' => ['nullable', 'exists:states,id'],
            'lga_id' => ['nullable', 'exists:lgas,id'],
            'category' => ['required', 'string', 'max:255'],
            'severity' => ['required', 'string', 'max:50'],
            'reporter_name' => ['nullable', 'string', 'max:255'],
            'reporter_phone' => ['nullable', 'string', 'max:50'],
            'reporter_email' => ['nullable', 'email', 'max:255'],
            'anonymous' => ['nullable', 'boolean'],
            'ward' => ['nullable', 'string', 'max:255'],
            'polling_unit' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'description' => ['required', 'string'],
            'incident_date' => ['nullable', 'date'],
            'incident_time' => ['nullable'],
            'people_affected' => ['nullable', 'integer', 'min:0'],
            'has_witnesses' => ['nullable', 'boolean'],
            'age_group' => ['nullable', 'string', 'in:18-24,25-34,35-44,45-54,55-64,65+,prefer_not_to_say',],
        ]);

        $data['reference'] = 'YERP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        $data['status'] = 'submitted';
        $data['verification_status'] = 'pending_review';
        $data['anonymous'] = (bool) ($data['anonymous'] ?? false);
        $data['has_witnesses'] = (bool) ($data['has_witnesses'] ?? false);

        $report = CitizenReport::create($data);

        return response()->json([
            'message' => 'Report submitted successfully.',
            'reference' => $report->reference,
            'report' => $report,
        ], 201);
    }
}
