<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReformAssessmentEvidence extends Model
{
    protected $table = 'reform_assessment_evidence';

    protected $fillable = [
        'reform_assessment_answer_id',
        'evidence_type_id',
        'title',
        'evidence_type',
        'source_url',
        'file_path',
        'notes',
        'verified',
        'uploaded_by',
    ];

    protected $casts = [
        'verified' => 'boolean',
    ];

    public function answer()
    {
        return $this->belongsTo(ReformAssessmentAnswer::class, 'reform_assessment_answer_id');
    }

    public function type()
    {
        return $this->belongsTo(EvidenceType::class, 'evidence_type_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
