<?php

namespace App\Services;

use App\Models\User;

class RecommendationService
{
    public function __construct(private readonly TmdbClient $tmdb) {}

    /**
     * @return array<int, array{id: int, media_type: string, title: string, overview: string, poster_path: string|null, release_date: string|null, vote_average: float, popularity: float}>
     */
    public function forUser(User $user): array
    {
        $favorites = $user->favoriteTitles()->get();
        $likes = $user->titleReactions()
            ->where('reaction', 'like')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $favoriteKeys = $favorites
            ->mapWithKeys(fn ($title): array => [$title->media_type.':'.$title->tmdb_id => true])
            ->all();

        $excluded = $favoriteKeys;

        foreach ($user->titleReactions()->get(['media_type', 'tmdb_id']) as $reaction) {
            $excluded[$reaction->media_type.':'.$reaction->tmdb_id] = true;
        }

        $seeds = $favorites
            ->map(fn ($title): array => [
                'tmdb_id' => (int) $title->tmdb_id,
                'media_type' => $title->media_type,
                'weight' => 1.0,
            ])
            ->concat($likes
                ->reject(fn ($title): bool => isset($favoriteKeys[$title->media_type.':'.$title->tmdb_id]))
                ->map(fn ($title): array => [
                    'tmdb_id' => (int) $title->tmdb_id,
                    'media_type' => $title->media_type,
                    'weight' => 1.5,
                ]));

        $recommendations = $this->tmdb->recommendationsForSeeds(array_values($seeds->all()));

        $candidates = [];

        foreach ($seeds as $seed) {
            $results = $recommendations[$seed['media_type'].':'.$seed['tmdb_id']];

            foreach ($results as $position => $result) {
                $key = $seed['media_type'].':'.$result['id'];

                if (isset($excluded[$key])) {
                    continue;
                }

                if (! isset($candidates[$key])) {
                    $candidates[$key] = [
                        ...$result,
                        'media_type' => $seed['media_type'],
                        'score' => 0.0,
                    ];
                }

                $candidates[$key]['score'] += $seed['weight'] / ($position + 1);
            }
        }

        $candidates = array_values($candidates);

        usort($candidates, fn (array $left, array $right): int => ($right['score'] <=> $left['score'])
            ?: ($right['popularity'] <=> $left['popularity'])
            ?: ($left['id'] <=> $right['id'])
        );

        return array_slice($candidates, 0, 40);
    }
}
