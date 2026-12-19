<?php

namespace App\Http\Middleware;

use App\Support\MovieDatabase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureMovieDatabase
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*') && ! $request->is('ready')) {
            return $next($request);
        }

        try {
            app(MovieDatabase::class)->ensureReady();
        } catch (Throwable $error) {
            report($error);

            return response()->json(['error' => 'Service unavailable'], 503);
        }

        return $next($request);
    }
}
