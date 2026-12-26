<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbException;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class RecommendationController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        if (request()->user()->favoriteTitles()->count() !== 10) {
            return redirect()->route('onboarding.show');
        }

        return Inertia::render('recommendations/index');
    }

    public function feed(RecommendationService $recommendations): JsonResponse|RedirectResponse
    {
        $user = request()->user();

        if ($user->favoriteTitles()->count() !== 10) {
            return redirect()->route('onboarding.show');
        }

        try {
            return response()->json([
                'results' => $recommendations->forUser($user),
            ]);
        } catch (TmdbException $exception) {
            Log::warning('TMDB recommendation lookup failed.', [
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
