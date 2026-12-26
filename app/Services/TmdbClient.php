<?php

namespace App\Services;

use App\Exceptions\TmdbException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class TmdbClient
{
    /**
     * @return array<int, array{id: int, title: string, overview: string, poster_path: string|null, release_date: string|null, vote_average: float}>
     */
    public function search(string $mediaType, string $query): array
    {
        $payload = $this->get('/search/'.$mediaType, [
            'query' => $query,
            'include_adult' => false,
        ]);

        $normalized = [];
        $titleKey = $mediaType === 'movie' ? 'title' : 'name';
        $dateKey = $mediaType === 'movie' ? 'release_date' : 'first_air_date';

        foreach ($this->resultsFrom($payload) as $result) {
            if (! is_array($result) || ! isset($result['id']) || ! is_numeric($result['id'])) {
                continue;
            }

            $title = $result[$titleKey] ?? null;

            if (! is_string($title) || $title === '') {
                continue;
            }

            $overview = $result['overview'] ?? null;
            $posterPath = $result['poster_path'] ?? null;
            $releaseDate = $result[$dateKey] ?? null;
            $voteAverage = $result['vote_average'] ?? null;

            $normalized[] = [
                'id' => (int) $result['id'],
                'title' => $title,
                'overview' => is_string($overview) ? $overview : '',
                'poster_path' => is_string($posterPath) ? $posterPath : null,
                'release_date' => is_string($releaseDate) ? $releaseDate : null,
                'vote_average' => is_numeric($voteAverage) ? (float) $voteAverage : 0.0,
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array{tmdb_id: int, media_type: string, weight?: float}>  $seeds
     * @return array<string, array<int, array{id: int, title: string, overview: string, poster_path: string|null, release_date: string|null, vote_average: float, popularity: float}>>
     */
    public function recommendationsForSeeds(array $seeds): array
    {
        if ($seeds === []) {
            return [];
        }

        $token = $this->readAccessToken();
        $baseUrl = rtrim((string) config('services.tmdb.base_url'), '/');
        $seedKeys = [];

        foreach ($seeds as $seed) {
            $seedKeys[$seed['media_type'].':'.$seed['tmdb_id']] = $seed;
        }

        try {
            $responses = Http::pool(function (Pool $pool) use ($seedKeys, $token, $baseUrl): array {
                $requests = [];

                foreach ($seedKeys as $key => $seed) {
                    $requests[$key] = $pool->as($key)
                        ->acceptJson()
                        ->withToken($token)
                        ->connectTimeout(3)
                        ->timeout(8)
                        ->retry(
                            2,
                            500,
                            static fn (Throwable $exception): bool => $exception instanceof ConnectionException
                                || ($exception instanceof RequestException
                                    && ($exception->response->serverError()
                                        || $exception->response->status() === 429)),
                            false,
                        )
                        ->get($baseUrl.'/'.$seed['media_type'].'/'.$seed['tmdb_id'].'/recommendations', [
                            'page' => 1,
                        ]);
                }

                return $requests;
            }, 4);
        } catch (ConnectionException $exception) {
            throw new TmdbException(
                502,
                'TMDB is temporarily unavailable. Please try again.',
                $exception,
            );
        }

        $recommendations = [];

        foreach ($seedKeys as $key => $seed) {
            $response = $responses[$key] ?? null;

            if ($response instanceof ConnectionException) {
                throw new TmdbException(
                    502,
                    'TMDB is temporarily unavailable. Please try again.',
                    $response,
                );
            }

            if (! $response instanceof Response || ! $response->successful()) {
                throw new TmdbException(
                    502,
                    'TMDB could not complete the request. Please try again.',
                    $response instanceof Throwable ? $response : null,
                    upstreamStatus: $response instanceof Response ? $response->status() : null,
                );
            }

            $payload = $response->json();

            if (! is_array($payload)) {
                throw new TmdbException(
                    502,
                    'TMDB returned an invalid response. Please try again.',
                );
            }

            $recommendations[$key] = $this->normalizeRecommendations($payload, $seed['media_type']);
        }

        return $recommendations;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, array{id: int, title: string, overview: string, poster_path: string|null, release_date: string|null, vote_average: float, popularity: float}>
     */
    private function normalizeRecommendations(array $payload, string $mediaType): array
    {
        $normalized = [];
        $titleKey = $mediaType === 'movie' ? 'title' : 'name';
        $dateKey = $mediaType === 'movie' ? 'release_date' : 'first_air_date';

        foreach ($this->resultsFrom($payload) as $result) {
            if (! is_array($result) || ! isset($result['id']) || ! is_numeric($result['id'])) {
                continue;
            }

            $title = $result[$titleKey] ?? null;

            if (! is_string($title) || $title === '') {
                continue;
            }

            $overview = $result['overview'] ?? null;
            $posterPath = $result['poster_path'] ?? null;
            $releaseDate = $result[$dateKey] ?? null;
            $voteAverage = $result['vote_average'] ?? null;
            $popularity = $result['popularity'] ?? null;

            $normalized[] = [
                'id' => (int) $result['id'],
                'title' => $title,
                'overview' => is_string($overview) ? $overview : '',
                'poster_path' => is_string($posterPath) ? $posterPath : null,
                'release_date' => is_string($releaseDate) ? $releaseDate : null,
                'vote_average' => is_numeric($voteAverage) ? (float) $voteAverage : 0.0,
                'popularity' => is_numeric($popularity) ? (float) $popularity : 0.0,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<array-key, mixed>
     */
    private function resultsFrom(array $payload): array
    {
        $results = $payload['results'] ?? null;

        if (! is_array($results)) {
            throw new TmdbException(
                502,
                'TMDB returned an invalid response. Please try again.',
            );
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query): array
    {
        $token = $this->readAccessToken();

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->connectTimeout(3)
                ->timeout(8)
                ->get(rtrim((string) config('services.tmdb.base_url'), '/').$path, $query);
        } catch (ConnectionException $exception) {
            throw new TmdbException(
                502,
                'TMDB is temporarily unavailable. Please try again.',
                $exception,
            );
        }

        if (! $response->successful()) {
            throw new TmdbException(
                502,
                'TMDB could not complete the request. Please try again.',
                upstreamStatus: $response->status(),
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new TmdbException(
                502,
                'TMDB returned an invalid response. Please try again.',
            );
        }

        return $payload;
    }

    private function readAccessToken(): string
    {
        $token = config('services.tmdb.read_access_token');

        if (! is_string($token) || $token === '') {
            throw new TmdbException(
                503,
                'TMDB is not configured. Add TMDB_API_READ_ACCESS_TOKEN to the server environment.',
            );
        }

        return $token;
    }
}
