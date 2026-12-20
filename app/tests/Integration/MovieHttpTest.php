<?php

namespace Tests\Integration;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MovieHttpTest extends TestCase
{
    public function test_movies_and_readiness_use_imported_csv(): void
    {
        config(['movies.csv_path' => base_path('tests/Fixtures/alternative.csv')]);
        $first = $this->getJson('/api/movies')->assertOk()->json();
        $this->assertCount(2, $first);
        $this->assertSame('First Film', $first[0]['title']);
        $this->getJson('/ready')->assertOk()->assertJson(['status' => 'ready']);
        $this->assertSame($first, $this->getJson('/api/movies')->assertOk()->json());
    }

    public function test_failed_recovery_returns_safe_503(): void
    {
        config(['movies.csv_path' => base_path('tests/Fixtures/alternative.csv')]);
        $this->getJson('/api/movies')->assertOk();
        DB::disconnect('sqlite');
        config(['movies.csv_path' => base_path('tests/Fixtures/invalid.csv')]);
        $this->getJson('/api/movies')->assertStatus(503)->assertExactJson(['error' => 'Service unavailable']);
    }

    public function test_invalid_producer_rejects_entire_csv(): void
    {
        config(['movies.csv_path' => base_path('tests/Fixtures/invalid-producer.csv')]);
        DB::disconnect('sqlite');

        $this->getJson('/api/producers/award-intervals')
            ->assertStatus(503)
            ->assertExactJson(['error' => 'Service unavailable']);
        $this->getJson('/api/movies')
            ->assertStatus(503)
            ->assertExactJson(['error' => 'Service unavailable']);
    }
}
