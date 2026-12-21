<?php

namespace Tests\Integration;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AwardIntervalsHttpTest extends TestCase
{
    public function test_retired_route_returns_not_found(): void
    {
        $this->getJson('/api/producers/award-intervals')->assertNotFound();
    }

    public function test_supplied_csv_matches_expected_intervals(): void
    {
        $this->getJson('/api/producer-award-intervals')->assertOk()->assertExactJson([
            'min' => [['producer' => 'Joel Silver', 'interval' => 1, 'previousWin' => 1990, 'followingWin' => 1991]],
            'max' => [['producer' => 'Matthew Vaughn', 'interval' => 13, 'previousWin' => 2002, 'followingWin' => 2015]],
        ]);
    }

    public function test_alternative_data_handles_ties_duplicate_years_and_row_order(): void
    {
        $rows = [
            '2004;Four;Studio;Alice and Bob;yes',
            '2000;One;Studio;Alice, Bob and Candy;yes',
            '2000;Two;Studio;Alice;yes',
            '2002;Three;Studio;Alice and Bob;yes',
            '2010;Five;Studio;Candy;yes',
            '2001;Nominee;Studio;Candy;',
        ];
        $expected = [
            'min' => [
                ['producer' => 'Alice', 'interval' => 2, 'previousWin' => 2000, 'followingWin' => 2002],
                ['producer' => 'Alice', 'interval' => 2, 'previousWin' => 2002, 'followingWin' => 2004],
                ['producer' => 'Bob', 'interval' => 2, 'previousWin' => 2000, 'followingWin' => 2002],
                ['producer' => 'Bob', 'interval' => 2, 'previousWin' => 2002, 'followingWin' => 2004],
            ],
            'max' => [['producer' => 'Candy', 'interval' => 10, 'previousWin' => 2000, 'followingWin' => 2010]],
        ];

        $this->assertSame($expected, $this->responseFor($rows));
        $this->assertSame($expected, $this->responseFor(array_reverse($rows)));
    }

    public function test_empty_and_single_interval_results(): void
    {
        $this->assertSame(['min' => [], 'max' => []], $this->responseFor(['2000;One;Studio;Alice;yes']));
        $entry = ['producer' => 'Alice', 'interval' => 3, 'previousWin' => 2000, 'followingWin' => 2003];
        $this->assertSame(['min' => [$entry], 'max' => [$entry]], $this->responseFor([
            '2003;Two;Studio;Alice;yes', '2000;One;Studio;Alice;yes',
        ]));
    }

    public function test_all_longest_interval_ties_are_returned(): void
    {
        $expected = [
            'min' => [
                ['producer' => 'Alice', 'interval' => 2, 'previousWin' => 2000, 'followingWin' => 2002],
                ['producer' => 'Bob', 'interval' => 2, 'previousWin' => 2005, 'followingWin' => 2007],
            ],
            'max' => [
                ['producer' => 'Alice', 'interval' => 8, 'previousWin' => 2002, 'followingWin' => 2010],
                ['producer' => 'Bob', 'interval' => 8, 'previousWin' => 2007, 'followingWin' => 2015],
            ],
        ];

        $this->assertSame($expected, $this->responseFor([
            '2015;Six;Studio;Bob;yes',
            '2000;One;Studio;Alice;yes',
            '2007;Four;Studio;Bob;yes',
            '2002;Two;Studio;Alice;yes',
            '2010;Five;Studio;Alice;yes',
            '2005;Three;Studio;Bob;yes',
        ]));
    }

    public function test_no_winners_or_only_same_year_wins_have_no_intervals(): void
    {
        $empty = ['min' => [], 'max' => []];
        $this->assertSame($empty, $this->responseFor([
            '2000;One;Studio;Alice;',
            '2003;Two;Studio;Alice;',
        ]));
        $this->assertSame($empty, $this->responseFor([
            '2000;One;Studio;Alice;yes',
            '2000;Two;Studio;Alice and Bob;yes',
            '2003;Three;Studio;Bob;',
        ]));
    }

    public function test_producer_identity_preserves_case_and_accents(): void
    {
        $this->assertSame([
            'min' => [
                ['producer' => 'Alice', 'interval' => 2, 'previousWin' => 2000, 'followingWin' => 2002],
                ['producer' => 'alice', 'interval' => 2, 'previousWin' => 2005, 'followingWin' => 2007],
                ['producer' => 'Álice', 'interval' => 2, 'previousWin' => 2010, 'followingWin' => 2012],
            ],
            'max' => [
                ['producer' => 'Alice', 'interval' => 2, 'previousWin' => 2000, 'followingWin' => 2002],
                ['producer' => 'alice', 'interval' => 2, 'previousWin' => 2005, 'followingWin' => 2007],
                ['producer' => 'Álice', 'interval' => 2, 'previousWin' => 2010, 'followingWin' => 2012],
            ],
        ], $this->responseFor([
            '2012;Six;Studio;Álice;yes',
            '2007;Four;Studio;alice;yes',
            '2002;Two;Studio;Alice;yes',
            '2010;Five;Studio;Álice;yes',
            '2005;Three;Studio;alice;yes',
            '2000;One;Studio;Alice;yes',
        ]));
    }

    public function test_producer_names_are_trimmed_without_splitting_and_inside_a_name(): void
    {
        $entry = ['producer' => 'Brandon', 'interval' => 3, 'previousWin' => 2000, 'followingWin' => 2003];
        $this->assertSame(['min' => [$entry], 'max' => [$entry]], $this->responseFor([
            '2000;One;Studio; Brandon and Alice ;yes',
            '2003;Two;Studio; Brandon , Bob ;yes',
        ]));
    }

    public function test_only_adjacent_winning_years_form_intervals(): void
    {
        $this->assertSame([
            'min' => [['producer' => 'Alice', 'interval' => 2, 'previousWin' => 2000, 'followingWin' => 2002]],
            'max' => [['producer' => 'Alice', 'interval' => 8, 'previousWin' => 2002, 'followingWin' => 2010]],
        ], $this->responseFor([
            '2010;Three;Studio;Alice;yes',
            '2000;One;Studio;Alice;yes',
            '2002;Two;Studio;Alice;yes',
        ]));
    }

    public function test_endpoint_recovers_after_a_failed_rebuild_when_valid_input_returns(): void
    {
        $this->getJson('/api/producer-award-intervals')->assertOk();
        DB::disconnect('sqlite');
        config(['movies.csv_path' => base_path('tests/Fixtures/invalid.csv')]);
        $this->getJson('/api/producer-award-intervals')->assertStatus(503);

        $entry = ['producer' => 'Alice', 'interval' => 3, 'previousWin' => 2000, 'followingWin' => 2003];
        $this->assertSame(['min' => [$entry], 'max' => [$entry]], $this->responseFor([
            '2000;One;Studio;Alice;yes',
            '2003;Two;Studio;Alice;yes',
        ], false));
    }

    public function test_failed_recovery_returns_safe_503(): void
    {
        $this->getJson('/api/producer-award-intervals')->assertOk();
        DB::disconnect('sqlite');
        config(['movies.csv_path' => base_path('tests/Fixtures/invalid.csv')]);
        $this->getJson('/api/producer-award-intervals')->assertStatus(503)->assertExactJson(['error' => 'Service unavailable']);
    }

    public function test_invalid_producer_rejects_entire_csv(): void
    {
        config(['movies.csv_path' => base_path('tests/Fixtures/invalid-producer.csv')]);
        DB::disconnect('sqlite');

        $this->getJson('/api/producer-award-intervals')
            ->assertStatus(503)
            ->assertExactJson(['error' => 'Service unavailable']);
    }

    /** @param list<string> $rows */
    private function responseFor(array $rows, bool $disconnect = true): array
    {
        $path = tempnam(sys_get_temp_dir(), 'award-intervals-');
        if ($path === false) {
            self::fail('Could not create a temporary CSV');
        }
        file_put_contents($path, "year;title;studios;producers;winner\n".implode("\n", $rows)."\n");

        try {
            if ($disconnect) {
                DB::disconnect('sqlite');
            }
            config(['movies.csv_path' => $path]);

            return $this->getJson('/api/producer-award-intervals')->assertOk()->json();
        } finally {
            unlink($path);
        }
    }
}
