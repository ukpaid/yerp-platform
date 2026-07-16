<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class State extends Model
{
    protected $fillable = [
        'name',
    ];

    public function lgas()
    {
        return $this->hasMany(Lga::class);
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
