<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvidenceType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function assessmentEvidence()
    {
        return $this->hasMany(ReformAssessmentEvidence::class);
    }
}
