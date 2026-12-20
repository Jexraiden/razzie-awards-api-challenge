<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MovieIndexController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = Validator::make($request->query(), [
            'winner' => ['sometimes', 'required', 'string', Rule::in(['yes', 'no'])],
        ])->validate();

        $query = DB::table('movies');
        if (isset($filters['winner'])) {
            $query->where('winner', $filters['winner'] === 'yes' ? 'yes' : '');
        }

        $movies = $query->orderBy('id')->get();

        return response()->json($movies);
    }
}
