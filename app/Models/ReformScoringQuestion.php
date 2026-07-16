<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReformScoringQuestion extends Model
{
    protected $fillable = [
        'reform_scoring_section_id',
        'question',
        'max_score',
        'guidance',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
        'max_score' => 'integer',
    ];

    public function section()
    {
        return $this->belongsTo(ReformScoringSection::class, 'reform_scoring_section_id');
    }

    public function answers()
    {
        return $this->hasMany(ReformAssessmentAnswer::class);
    }
}
