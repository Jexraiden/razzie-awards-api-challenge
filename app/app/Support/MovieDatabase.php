<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class MovieDatabase
{
    public function ready(): bool
    {
        return DB::connection('sqlite')->getSchemaBuilder()->hasTable('movies');
    }

    public function ensureReady(): void
    {
        if (! $this->ready()) {
            $this->initialize();
        }
    }

    public function initialize(): void
    {
        $path = config('movies.csv_path');
        if (! is_string($path) || ! is_readable($path)) {
            throw new RuntimeException('Movie CSV is missing or unreadable');
        }

        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Movie CSV cannot be opened');
        }

        try {
            if (fgetcsv($stream, 0, ';') !== ['year', 'title', 'studios', 'producers', 'winner']) {
                throw new RuntimeException('Invalid movie CSV header');
            }

            $movies = [];
            while (($cells = fgetcsv($stream, 0, ';')) !== false) {
                if (count($cells) !== 5 || ! preg_match('/^[0-9]{4}$/', $cells[0]) ||
                    trim($cells[1]) === '' || trim($cells[2]) === '' || trim($cells[3]) === '' ||
                    ! in_array($cells[4], ['', 'yes'], true)) {
                    throw new RuntimeException('Invalid movie CSV row');
                }
                $producers = preg_split('/\s*,\s*(?:and\s+)?|\s+and\s+/u', $cells[3]);
                if ($producers === false || count($producers) === 0 || count(array_filter($producers, fn ($name) => trim($name) === '')) !== 0) {
                    throw new RuntimeException('Invalid movie producers');
                }
                $movies[] = [
                    'year' => (int) $cells[0], 'title' => $cells[1], 'studios' => $cells[2],
                    'producers' => $cells[3], 'winner' => $cells[4],
                ];
            }
            if ($movies === []) {
                throw new RuntimeException('Movie CSV is empty');
            }
        } finally {
            fclose($stream);
        }

        $connection = DB::connection('sqlite');
        $connection->transaction(function () use ($connection, $movies): void {
            $connection->statement('DROP TABLE IF EXISTS movies');
            $connection->statement('CREATE TABLE movies (id INTEGER PRIMARY KEY AUTOINCREMENT, year INTEGER NOT NULL, title TEXT NOT NULL, studios TEXT NOT NULL, producers TEXT NOT NULL, winner TEXT NOT NULL)');
            foreach ($movies as $movie) {
                $connection->table('movies')->insert($movie);
            }
        });
    }
}
