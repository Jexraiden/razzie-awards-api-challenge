<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/movies', function () {
    // Keep the imported records in source order for this read-only endpoint.
    return response()->json(DB::table('movies')->orderBy('id')->get());
});
