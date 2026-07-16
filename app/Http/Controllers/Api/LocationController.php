<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lga;
use App\Models\State;

class LocationController extends Controller
{
    public function states()
    {
        return State::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function lgas(State $state)
    {
        return Lga::query()
            ->where('state_id', $state->id)
            ->orderBy('name')
            ->get(['id', 'name', 'state_id']);
    }
}
