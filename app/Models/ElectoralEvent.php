<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectoralEvent extends Model
{
    protected $fillable = [
        'electoral_cycle_id',
        'parent_event_id',
        'name',
        'slug',
        'event_type',
        'election_date',
        'observation_start_date',
        'observation_end_date',
        'status',
        'description',
        'source_url',
        'published',
    ];

    protected $casts = [
        'election_date' => 'date',
        'observation_start_date' => 'date',
        'observation_end_date' => 'date',
        'published' => 'boolean',
    ];

    public function cycle()
    {
        return $this->belongsTo(
            ElectoralCycle::class,
            'electoral_cycle_id'
        );
    }

    public function parent()
    {
        return $this->belongsTo(
            ElectoralEvent::class,
            'parent_event_id'
        );
    }

    public function children()
    {
        return $this->hasMany(
            ElectoralEvent::class,
            'parent_event_id'
        );
    }

    public function contests()
    {
        return $this->hasMany(
            ElectoralContest::class,
            'electoral_event_id'
        );
    }

    public function reformAssessments()
    {
        return $this->hasMany(
            ReformAssessment::class,
            'electoral_event_id'
        );
    }
}
