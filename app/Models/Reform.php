<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reform extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'status',
        'priority',
        'overall_score',
        'summary',
        'overview',
        'what_changed',
        'why_it_matters',
        'youth_impact',
        'yerp_position',
        'featured',
        'published',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'published' => 'boolean',
        'overall_score' => 'integer',
    ];

    public function updates()
    {
        return $this->hasMany(ReformUpdate::class);
    }

    public function timelines()
    {
        return $this->hasMany(ReformTimeline::class)->orderBy('sort_order');
    }

    public function documents()
    {
        return $this->hasMany(ReformDocument::class);
    }

    public function recommendations()
    {
        return $this->hasMany(ReformRecommendation::class);
    }

    public function reports()
    {
        return $this->hasMany(CitizenReport::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
    public function assessments()
    {
    return $this->hasMany(ReformAssessment::class);
    }

    public function latestAssessment()
    {
      return $this->hasOne(ReformAssessment::class)
        ->ofMany(
            ['updated_at' => 'max'],
            function ($query) {
                $query
                    ->where('assessment_context', 'baseline')
                    ->whereNull('electoral_event_id')
                    ->whereNull('electoral_contest_id');
            }
        );
    }

    public function publishedAssessment()
    {
    return $this->hasOne(ReformAssessment::class)
        ->where('status', 'published')
        ->latestOfMany();
      }

    public function assessmentAnswers()
    {
    return $this->hasMany(ReformAssessmentAnswer::class);
    }

    public function eventAssessments()
    {
      return $this->hasMany(ReformAssessment::class)
          ->whereNotNull('electoral_event_id');
    }
}
