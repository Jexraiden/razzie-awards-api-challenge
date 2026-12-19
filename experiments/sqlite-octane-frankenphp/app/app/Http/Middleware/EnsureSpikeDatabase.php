<?php

namespace App\Http\Middleware;

use App\Support\SpikeDatabase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureSpikeDatabase
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $database = app(SpikeDatabase::class);
            if (!$database->ready()) {
                $database->initialize('recovered');
            }
        } catch (Throwable $error) {
            report($error);
            return response()->json(['error' => 'Database initialization failed'], 503);
        }

        return $next($request);
    }
}
