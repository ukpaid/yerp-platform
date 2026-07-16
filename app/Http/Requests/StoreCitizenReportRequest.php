<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCitizenReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reform_id' => ['nullable', 'exists:reforms,id'],
            'category' => ['required', 'string', 'max:150'],
            'severity' => ['nullable', 'in:low,medium,high,critical'],
            'reporter_name' => ['nullable', 'string', 'max:150'],
            'reporter_phone' => ['nullable', 'string', 'max:80'],
            'reporter_email' => ['nullable', 'email', 'max:150'],
            'anonymous' => ['nullable', 'boolean'],
            'state_id' => ['nullable', 'exists:states,id'],
            'lga_id' => ['nullable', 'exists:lgas,id'],
            'ward' => ['nullable', 'string', 'max:150'],
            'polling_unit' => ['nullable', 'string', 'max:180'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'description' => ['required', 'string', 'min:10'],
            'incident_date' => ['nullable', 'date'],
            'incident_time' => ['nullable'],
            'people_affected' => ['nullable', 'integer', 'min:0'],
            'has_witnesses' => ['nullable', 'boolean'],
        ];
    }
}
