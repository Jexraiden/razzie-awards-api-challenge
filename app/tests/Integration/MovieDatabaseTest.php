<?php

namespace Tests\Integration;

use App\Support\MovieDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class MovieDatabaseTest extends TestCase
{
    public function test_supplied_csv_imports_completely_and_recovers_after_connection_loss(): void
    {
        $database = app(MovieDatabase::class);
        $database->initialize();
        $count = DB::table('movies')->count();
        $this->assertGreaterThan(100, $count);
        DB::disconnect('sqlite');
        $database->ensureReady();
        $this->assertSame($count, DB::table('movies')->count());
    }

    public function test_alternative_csv_and_invalid_csv(): void
    {
        config(['movies.csv_path' => base_path('tests/Fixtures/alternative.csv')]);
        app(MovieDatabase::class)->initialize();
        $this->assertSame(2, DB::table('movies')->count());
        $this->assertSame('A and B', DB::table('movies')->first()->producers);

        config(['movies.csv_path' => base_path('tests/Fixtures/invalid.csv')]);
        $this->expectException(RuntimeException::class);
        app(MovieDatabase::class)->initialize();
    }
}
