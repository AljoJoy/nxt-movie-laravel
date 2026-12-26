<?php

namespace App\Http\Controllers;

use App\Models\FavoriteTitle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TitleReactionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tmdb_id' => ['required', 'integer', 'min:1'],
            'media_type' => ['required', Rule::in(['movie', 'tv'])],
            'reaction' => ['required', Rule::in(['like', 'dislike'])],
        ]);

        $user = $request->user();

        if (FavoriteTitle::query()
            ->whereBelongsTo($user)
            ->where('media_type', $validated['media_type'])
            ->where('tmdb_id', $validated['tmdb_id'])
            ->exists()) {
            return back()->withErrors([
                'tmdb_id' => 'Favorite titles cannot be rated.',
            ]);
        }

        $user->titleReactions()->updateOrCreate(
            [
                'tmdb_id' => $validated['tmdb_id'],
                'media_type' => $validated['media_type'],
            ],
            ['reaction' => $validated['reaction']],
        );

        return back();
    }
}
