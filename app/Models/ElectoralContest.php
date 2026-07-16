<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectoralContest extends Model
{
    protected $fillable = [
        'electoral_event_id',
        'state_id',
        'lga_id',
        'name',
        'office_type',
        'scope',
        'jurisdiction_name',
        'election_date',
        'status',
        'published',
    ];

    protected $casts = [
        'election_date' => 'date',
        'published' => 'boolean',
    ];

    public function event()
    {
        return $this->belongsTo(
            ElectoralEvent::class,
            'electoral_event_id'
        );
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function lga()
    {
        return $this->belongsTo(Lga::class);
    }

    public function assessments()
    {
        return $this->hasMany(
            ReformAssessment::class,
            'electoral_contest_id'
        );
    }
}
