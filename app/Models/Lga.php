<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lga extends Model
{
    protected $fillable = [
        'state_id',
        'name',
    ];

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function citizenReports()
    {
        return $this->hasMany(CitizenReport::class);
    }

    public function contests()
    {
        return $this->hasMany(ElectoralContest::class);
    }
}
