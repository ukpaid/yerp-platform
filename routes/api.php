<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReformController;
use App\Http\Controllers\Api\CitizenReportController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MapController;

Route::get('/dashboard', [DashboardController::class, 'index']);

Route::get('/reforms', [ReformController::class, 'index']);
Route::get('/reforms/{slug}', [ReformController::class, 'show']);

Route::get('/citizen-reports', [CitizenReportController::class, 'index']);
Route::post('/citizen-reports', [CitizenReportController::class, 'store']);
Route::get('/states', [LocationController::class, 'states']);
Route::get('/states/{state}/lgas', [LocationController::class, 'lgas']);
Route::post('/citizen-reports', [CitizenReportController::class, 'store']);
Route::get('/map-data', [MapController::class, 'index']);
