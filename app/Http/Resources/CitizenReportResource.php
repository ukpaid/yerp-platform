<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CitizenReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,

            'category' => $this->category,

            'severity' => $this->severity,

            'status' => $this->status,

            'verification_status' => $this->verification_status,

            'state_id' => $this->state_id,
            'state_name' => $this->state?->name,

            'lga_id' => $this->lga_id,
            'lga_name' => $this->lga?->name,

            'ward' => $this->ward,

            'polling_unit' => $this->polling_unit,

            'description' => $this->description,

            'incident_date' => $this->incident_date,

            'incident_time' => $this->incident_time,

            'people_affected' => $this->people_affected,

            'created_at' => $this->created_at,

            'updated_at' => $this->updated_at,
        ];
    }
}
