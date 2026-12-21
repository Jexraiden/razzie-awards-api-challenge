<?php

namespace Tests\Integration;

use Tests\TestCase;

class MovieHttpTest extends TestCase
{
    public function test_movie_listing_route_is_unavailable(): void
    {
        foreach (['/api/movies', '/api/movies?winner=yes', '/api/movies?winner=no'] as $url) {
            $this->getJson($url)->assertNotFound();
        }
    }
}
