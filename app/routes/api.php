<?php

use App\Http\Controllers\AwardIntervalsController;
use App\Http\Controllers\MovieIndexController;
use Illuminate\Support\Facades\Route;

Route::get('/movies', MovieIndexController::class);

Route::get('/producer-award-intervals', AwardIntervalsController::class);
