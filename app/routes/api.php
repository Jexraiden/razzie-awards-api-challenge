<?php

use App\Http\Controllers\AwardIntervalsController;
use App\Http\Controllers\MovieIndexController;
use Illuminate\Support\Facades\Route;

// Retained for possible reactivation; the movie listing is not a public route.
// Route::get('/movies', MovieIndexController::class);

Route::get('/producer-award-intervals', AwardIntervalsController::class);
