<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class SpikeDatabase
{
    public function ready(): bool
    {
        return DB::connection('sqlite')->getSchemaBuilder()->hasTable('movies');
    }

    public function initialize(string $event): void
    {
        $path = env('SPIKE_CSV');
        if (!$path || !is_readable($path)) {
            throw new RuntimeException('CSV is missing or unreadable');
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('CSV cannot be opened');
        }
        try {
            if (fgetcsv($handle, 0, ';') !== ['year', 'title', 'studios', 'producers', 'winner']) {
                throw new RuntimeException('Invalid CSV header');
            }
            $rows = [];
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                if (count($row) !== 5 || !ctype_digit($row[0]) || $row[1] === '') {
                    throw new RuntimeException('Invalid CSV row');
                }
                $rows[] = ['year' => (int) $row[0], 'title' => $row[1], 'winner' => $row[4]];
            }
        } finally {
            fclose($handle);
        }
        DB::connection('sqlite')->transaction(function () use ($rows): void {
            DB::statement('CREATE TABLE movies (year INTEGER NOT NULL, title TEXT NOT NULL, winner TEXT)');
            foreach ($rows as $row) {
                DB::table('movies')->insert($row);
            }
        });
        file_put_contents(storage_path('logs/spike-events.log'), json_encode([
            'event' => $event, 'time' => gmdate('c'), 'pid' => getmypid(),
            'worker_id' => app('spike.worker_id'), 'rows' => count($rows),
        ]).PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
