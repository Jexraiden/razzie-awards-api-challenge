<?php

namespace App\Support;

use RuntimeException;

class ProducerNames
{
    /** @return list<string> */
    public function parse(string $value): array
    {
        $names = preg_split('/\s*,\s*(?:and\s+)?|\s+and\s+/u', $value);
        if ($names === false || $names === []) {
            throw new RuntimeException('Invalid movie producers');
        }

        $names = array_map(trim(...), $names);
        if (in_array('', $names, true)) {
            throw new RuntimeException('Invalid movie producers');
        }

        return $names;
    }
}
