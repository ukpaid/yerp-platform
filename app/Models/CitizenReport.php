<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\State;
use App\Models\Lga;

class CitizenReport extends Model
{
    protected $fillable = [
        'reference',
        'reform_id',
        'state_id',
        'lga_id',
        'category',
        'severity',
        'status',
        'verification_status',
        'reporter_name',
        'reporter_phone',
        'reporter_email',
        'anonymous',
        'ward',
        'polling_unit',
        'latitude',
        'longitude',
        'description',
        'incident_date',
        'incident_time',
        'people_affected',
        'has_witnesses',
        'verified_by',
        'verified_at',
        'resolved_at',
        'age_group',
    ];

    protected $casts = [
        'anonymous' => 'boolean',
        'has_witnesses' => 'boolean',
        'incident_date' => 'date',
        'verified_at' => 'datetime',
        'resolved_at' => 'datetime',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function reform()
    {
        return $this->belongsTo(Reform::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function evidence()
    {
        return $this->hasMany(ReportEvidence::class);
    }

    public function comments()
    {
        return $this->hasMany(ReportComment::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }
}
