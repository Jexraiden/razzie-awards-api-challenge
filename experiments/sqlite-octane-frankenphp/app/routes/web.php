<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/probe', function () {
    return response()->json([
        'pid' => getmypid(),
        'worker_id' => app('spike.worker_id'),
        'rows' => \Illuminate\Support\Facades\DB::table('movies')->count(),
        'winners' => \Illuminate\Support\Facades\DB::table('movies')->where('winner', 'yes')->count(),
    ]);
});

Route::get('/probe/disconnect', function () {
    \Illuminate\Support\Facades\DB::disconnect('sqlite');

    return response()->json(['worker_id' => app('spike.worker_id'), 'disconnected' => true]);
});
