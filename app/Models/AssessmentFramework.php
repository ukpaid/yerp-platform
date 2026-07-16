<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentFramework extends Model
{
    protected $fillable = [
        'name',
        'version',
        'description',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function sections()
    {
        return $this->hasMany(ReformScoringSection::class);
    }

    public function assessments()
    {
        return $this->hasMany(ReformAssessment::class);
    }
}
