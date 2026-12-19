<?php

namespace App\Providers;

use App\Support\MovieDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Events\WorkerStarting;
use Throwable;

class MovieDatabaseServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(WorkerStarting::class, function (): void {
            try {
                app(MovieDatabase::class)->initialize();
            } catch (Throwable $error) {
                Log::error('Movie database startup failed', ['reason' => $error->getMessage()]);
                throw $error;
            }
        });
    }
}
