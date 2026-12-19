<?php

namespace App\Providers;

use App\Support\SpikeDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Events\WorkerStarting;

class SpikeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(WorkerStarting::class, function (): void {
            $workerId = bin2hex(random_bytes(8));
            app()->instance('spike.worker_id', $workerId);
            app(SpikeDatabase::class)->initialize('initialized');
        });
    }
}
