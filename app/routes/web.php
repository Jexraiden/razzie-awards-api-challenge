<?php

use Illuminate\Support\Facades\Route;

Route::get('/ready', function () {
    return response()->json(['status' => 'ready']);
});
