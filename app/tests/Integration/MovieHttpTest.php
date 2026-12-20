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

    public function test_supplied_csv_filters_preserve_source_values(): void
    {
        $all = $this->getJson('/api/movies')->assertOk()->json();
        $winners = $this->getJson('/api/movies?winner=yes')->assertOk()->json();
        $nonWinners = $this->getJson('/api/movies?winner=no')->assertOk()->json();

        $this->assertCount(206, $all);
        $this->assertCount(42, $winners);
        $this->assertCount(164, $nonWinners);
        $this->assertSame(['id', 'year', 'title', 'studios', 'producers', 'winner'], array_keys($all[0]));
        $this->assertSame('Can\'t Stop the Music', $all[0]['title']);
        $this->assertSame('yes', $winners[0]['winner']);
        $this->assertSame('', $nonWinners[0]['winner']);
        $this->assertSame($all, collect(array_merge($winners, $nonWinners))->sortBy('id')->values()->all());
    }

    public function test_filters_handle_empty_results_and_invalid_values(): void
    {
        config(['movies.csv_path' => base_path('tests/Fixtures/non-winners.csv')]);
        DB::disconnect('sqlite');
        $all = $this->getJson('/api/movies')->assertOk()->json();
        $this->assertCount(2, $all);
        $this->assertSame([], $this->getJson('/api/movies?winner=yes')->assertOk()->json());
        $this->assertCount(2, $this->getJson('/api/movies?winner=no')->assertOk()->json());

        foreach (['winner=', 'winner=YES', 'winner[]=yes'] as $query) {
            $this->getJson('/api/movies?'.$query)->assertStatus(422)->assertJsonStructure(['message', 'errors']);
        }
    }
}
