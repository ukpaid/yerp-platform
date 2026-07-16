<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReformAssessmentAnswer extends Model
{
    protected $fillable = [
        'reform_assessment_id',
        'reform_id',
        'reform_scoring_question_id',
        'assessment_scale_id',
        'answer',
        'score_awarded',
        'comments',
        'assessed_by',
        'assessed_at',
    ];

    protected $casts = [
        'score_awarded' => 'decimal:2',
        'assessed_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function assessment()
    {
        return $this->belongsTo(ReformAssessment::class, 'reform_assessment_id');
    }

    public function reform()
    {
        return $this->belongsTo(Reform::class);
    }

    public function question()
    {
        return $this->belongsTo(ReformScoringQuestion::class, 'reform_scoring_question_id');
    }

    public function scale()
    {
        return $this->belongsTo(AssessmentScale::class, 'assessment_scale_id');
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function evidence()
    {
        return $this->hasMany(ReformAssessmentEvidence::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    public function isVerified(): bool
    {
        return $this->evidence()->where('verified', true)->exists();
    }

    public function evidenceCount(): int
    {
        return $this->evidence()->count();
    }
}
