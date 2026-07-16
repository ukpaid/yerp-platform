<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentScale extends Model
{
    protected $fillable = [
        'label',
        'value',
        'percentage',
        'excluded',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'excluded' => 'boolean',
        'active' => 'boolean',
        'percentage' => 'integer',
    ];

    public function answers()
    {
        return $this->hasMany(ReformAssessmentAnswer::class);
    }
}
