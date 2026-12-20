<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class AwardIntervals
{
    public function __construct(private readonly ProducerNames $producerNames) {}

    public function calculate(): array
    {
        return $this->extrema($this->intervalsFor($this->winningYearsByProducer()));
    }

    private function extrema(iterable $intervals): array
    {
        $min = null;
        $max = null;
        $shortest = [];
        $longest = [];
        foreach ($intervals as $interval) {
            $length = $interval['interval'];
            if ($min === null || $length < $min) {
                $min = $length;
                $shortest = [$interval];
            } elseif ($length === $min) {
                $shortest[] = $interval;
            }
            if ($max === null || $length > $max) {
                $max = $length;
                $longest = [$interval];
            } elseif ($length === $max) {
                $longest[] = $interval;
            }
        }

        $compare = function (array $a, array $b): int {
            $left = [$a['producer'], $a['previousWin'], $a['followingWin']];
            $right = [$b['producer'], $b['previousWin'], $b['followingWin']];

            return $left <=> $right;
        };
        usort($shortest, $compare);
        usort($longest, $compare);

        return [
            'min' => $shortest,
            'max' => $longest,
        ];
    }

    private function winningYearsByProducer(): array
    {
        $years = [];
        $winningMovies = DB::table('movies')->where('winner', 'yes')->get(['year', 'producers']);
        foreach ($winningMovies as $movie) {
            $producers = $this->producerNames->parse($movie->producers);
            foreach ($producers as $producer) {
                $years[$producer][(int) $movie->year] = true;
            }
        }

        return $years;
    }

    private function intervalsFor(array $years): iterable
    {
        foreach ($years as $producer => $wins) {
            $winningYears = array_keys($wins);
            sort($winningYears, SORT_NUMERIC);
            for ($i = 1; $i < count($winningYears); $i++) {
                yield [
                    'producer' => $producer,
                    'interval' => $winningYears[$i] - $winningYears[$i - 1],
                    'previousWin' => $winningYears[$i - 1],
                    'followingWin' => $winningYears[$i],
                ];
            }
        }

    }
}
