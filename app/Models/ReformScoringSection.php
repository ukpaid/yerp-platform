<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReformScoringSection extends Model
{
    protected $fillable = [
        'assessment_framework_id',
        'name',
        'slug',
        'weight',
        'description',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
        'weight' => 'integer',
    ];

    public function framework()
    {
        return $this->belongsTo(AssessmentFramework::class, 'assessment_framework_id');
    }

    public function questions()
    {
        return $this->hasMany(ReformScoringQuestion::class)->orderBy('sort_order');
    }
}
