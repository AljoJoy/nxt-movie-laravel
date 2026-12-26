<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFavoriteTitlesRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(): Response|RedirectResponse
    {
        $user = request()->user();
        $favorites = $user->favoriteTitles()->get(['tmdb_id', 'media_type']);

        if ($favorites->count() === 10) {
            return redirect()->route('recommendations.index');
        }

        return Inertia::render('onboarding/index', [
            'favorites' => $favorites,
        ]);
    }

    public function store(StoreFavoriteTitlesRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            $user->favoriteTitles()->delete();

            $favorites = [];

            foreach ($validated['movies'] as $tmdbId) {
                $favorites[] = ['tmdb_id' => $tmdbId, 'media_type' => 'movie'];
            }

            foreach ($validated['series'] as $tmdbId) {
                $favorites[] = ['tmdb_id' => $tmdbId, 'media_type' => 'tv'];
            }

            $user->favoriteTitles()->createMany($favorites);
        });

        return redirect()->route('recommendations.index');
    }
}
