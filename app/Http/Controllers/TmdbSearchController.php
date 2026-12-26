<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbException;
use App\Http\Requests\TmdbSearchRequest;
use App\Services\TmdbClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class TmdbSearchController extends Controller
{
    public function index(TmdbSearchRequest $request, TmdbClient $tmdb): JsonResponse
    {
        $validated = $request->validated();

        try {
            return response()->json([
                'results' => $tmdb->search($validated['media_type'], $validated['query']),
            ]);
        } catch (TmdbException $exception) {
            Log::warning('TMDB search failed.', [
                'status' => $exception->httpStatus,
                'upstream_status' => $exception->upstreamStatus,
                'upstream_failure' => $exception->getPrevious() !== null
                    ? get_class($exception->getPrevious())
                    : null,
            ]);

            return response()->json([
                'message' => $exception->publicMessage,
            ], $exception->httpStatus);
        }
    }
}
