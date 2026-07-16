<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReformResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'category' => $this->category,
            'status' => $this->status,
            'priority' => $this->priority,
            'overall_score' => round($this->latestAssessment?->overall_score ?? 0, 1),
            'summary' => $this->summary,
            'overview' => $this->overview,
            'what_changed' => $this->what_changed,
            'why_it_matters' => $this->why_it_matters,
            'youth_impact' => $this->youth_impact,
            'yerp_position' => $this->yerp_position,
            'featured' => (bool) $this->featured,
            'published' => (bool) $this->published,
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
