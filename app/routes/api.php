<?php

use App\Http\Controllers\AwardIntervalsController;
use App\Http\Controllers\MovieIndexController;
use Illuminate\Support\Facades\Route;

Route::get('/movies', MovieIndexController::class);

Route::get('/producers/award-intervals', AwardIntervalsController::class);
