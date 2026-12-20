<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/movies', function () {
    return response()->json(DB::table('movies')->orderBy('id')->get());
});
