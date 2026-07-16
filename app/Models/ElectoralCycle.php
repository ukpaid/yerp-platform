<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectoralCycle extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'cycle_type',
        'start_date',
        'end_date',
        'description',
        'active',
        'published',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'active' => 'boolean',
        'published' => 'boolean',
    ];

    public function events()
    {
        return $this->hasMany(ElectoralEvent::class);
    }
}
