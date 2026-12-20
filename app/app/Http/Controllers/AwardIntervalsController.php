<?php

namespace App\Http\Controllers;

use App\Support\AwardIntervals;
use Illuminate\Http\JsonResponse;

class AwardIntervalsController extends Controller
{
    public function __invoke(AwardIntervals $intervals): JsonResponse
    {
        return response()->json($intervals->calculate());
    }
}
