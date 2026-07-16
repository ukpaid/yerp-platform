<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\ReformScoringQuestion;

class ReformAssessment extends Model
{
    protected $fillable = [
        'reform_id',
        'assessment_framework_id',
        'assessment_name',
        'assessment_period',
        'assessment_context',
        'electoral_event_id',
        'electoral_contest_id',
        'baseline_assessment_id',
        'observation_start_date',
        'observation_end_date',
        'status',
        'overall_score',
        'legal_score',
        'administrative_score',
        'communication_score',
        'operational_score',
        'transparency_score',
        'assessed_by',
        'verified_by',
        'approved_by',
        'assessed_at',
        'verified_at',
        'approved_at',
        'published_at',
        'notes',
    ];

    protected $casts = [
        'overall_score' => 'decimal:2',
        'legal_score' => 'decimal:2',
        'administrative_score' => 'decimal:2',
        'communication_score' => 'decimal:2',
        'operational_score' => 'decimal:2',
        'transparency_score' => 'decimal:2',
        'assessed_at' => 'datetime',
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'published_at' => 'datetime',
        'assessment_context' => 'string',
        'observation_start_date' => 'date',
        'observation_end_date' => 'date',
    ];

    public function reform()
    {
        return $this->belongsTo(Reform::class);
    }

    public function framework()
    {
        return $this->belongsTo(AssessmentFramework::class, 'assessment_framework_id');
    }

    public function answers()
    {
        return $this->hasMany(ReformAssessmentAnswer::class);
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function electoralEvent()
    {
    return $this->belongsTo(ElectoralEvent::class);
    }

    public function electoralContest()
    {
    return $this->belongsTo(ElectoralContest::class);
    }

    public function baselineAssessment()
    {
      return $this->belongsTo(
          ReformAssessment::class,
            'baseline_assessment_id'
    );
  }

  public function followUpAssessments()
  {
    return $this->hasMany(
        ReformAssessment::class,
        'baseline_assessment_id'
    );
  }

  public function scopeBaseline($query)
{
    return $query
        ->where('assessment_context', 'baseline')
        ->whereNull('electoral_event_id')
        ->whereNull('electoral_contest_id');
}

  public function scopeForEvent($query, int $eventId)
  {
      return $query->where('electoral_event_id', $eventId);
  }

  public function scopeForContest($query, int $contestId)
  {
      return $query->where('electoral_contest_id', $contestId);
  }

  public function getAnsweredQuestionsAttribute(): int
{
    return $this->answers()
        ->where('answer', '!=', 'not_assessed')
        ->count();
}

public function getTotalQuestionsAttribute(): int
{
    return ReformScoringQuestion::where('active', true)->count();
}

public function getCompletionPercentageAttribute(): float
{
    if ($this->total_questions == 0) {
        return 0;
    }

    return round(
        ($this->answered_questions / $this->total_questions) * 100,
        1
    );
}

}
