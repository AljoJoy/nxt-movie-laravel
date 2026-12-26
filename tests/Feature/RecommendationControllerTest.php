<?php

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

it('returns a mixed feed without favorites or previously rated titles', function () {
    config()->set('services.tmdb.read_access_token', 'test-read-token');
    Http::preventStrayRequests();
    Http::fake([
        'api.themoviedb.org/3/movie/*/recommendations*' => Http::response([
            'results' => [
                ['id' => 1, 'title' => 'A favorite', 'overview' => '', 'poster_path' => null, 'release_date' => '2020-01-01', 'vote_average' => 8, 'popularity' => 10],
                ['id' => 98, 'title' => 'Already liked', 'overview' => '', 'poster_path' => null, 'release_date' => '2020-01-01', 'vote_average' => 7, 'popularity' => 9],
                ['id' => 99, 'title' => 'Already disliked', 'overview' => '', 'poster_path' => null, 'release_date' => '2020-01-01', 'vote_average' => 6, 'popularity' => 8],
                ['id' => 200, 'title' => 'New movie', 'overview' => 'A new movie pick.', 'poster_path' => '/movie.jpg', 'release_date' => '2024-01-01', 'vote_average' => 8.2, 'popularity' => 25],
            ],
        ]),
        'api.themoviedb.org/3/tv/*/recommendations*' => Http::response([
            'results' => [
                ['id' => 201, 'name' => 'New series', 'overview' => 'A new series pick.', 'poster_path' => '/series.jpg', 'first_air_date' => '2023-01-01', 'vote_average' => 8.1, 'popularity' => 24],
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $user->favoriteTitles()->createMany([
        ...collect(range(1, 5))->map(fn (int $id): array => ['tmdb_id' => $id, 'media_type' => 'movie'])->all(),
        ...collect(range(11, 15))->map(fn (int $id): array => ['tmdb_id' => $id, 'media_type' => 'tv'])->all(),
    ]);
    $user->titleReactions()->createMany([
        ['tmdb_id' => 98, 'media_type' => 'movie', 'reaction' => 'like'],
        ['tmdb_id' => 99, 'media_type' => 'movie', 'reaction' => 'dislike'],
    ]);

    $response = $this->actingAs($user)->getJson(route('recommendations.feed'));

    $response->assertOk()
        ->assertJsonCount(2, 'results')
        ->assertJsonFragment(['id' => 200, 'media_type' => 'movie', 'title' => 'New movie'])
        ->assertJsonFragment(['id' => 201, 'media_type' => 'tv', 'title' => 'New series'])
        ->assertJsonMissing(['id' => 1])
        ->assertJsonMissing(['id' => 98])
        ->assertJsonMissing(['id' => 99]);
    Http::assertSent(fn ($request): bool => str_contains($request->url(), '/movie/98/recommendations')
    );
});

it('retries a transient TMDB recommendation failure', function () {
    config()->set('services.tmdb.read_access_token', 'test-read-token');
    Http::preventStrayRequests();
    $attempts = 0;
    Http::fake([
        'api.themoviedb.org/3/movie/*/recommendations*' => function () use (&$attempts) {
            $attempts++;

            return Http::response(['results' => []], $attempts === 1 ? 503 : 200);
        },
    ]);

    $user = User::factory()->create();
    $user->favoriteTitles()->createMany(
        collect(range(1, 10))
            ->map(fn (int $id): array => ['tmdb_id' => $id, 'media_type' => 'movie'])
            ->all(),
    );

    $response = $this->actingAs($user)->getJson(route('recommendations.feed'));

    $response->assertOk()
        ->assertJsonCount(0, 'results');
    expect($attempts)->toBe(11);
});

it('logs the upstream status when TMDB rejects a recommendation request', function () {
    config()->set('services.tmdb.read_access_token', 'test-read-token');
    Http::preventStrayRequests();
    Http::fake([
        'api.themoviedb.org/3/movie/*/recommendations*' => Http::response([], 401),
    ]);

    $user = User::factory()->create();
    $user->favoriteTitles()->createMany(
        collect(range(1, 10))
            ->map(fn (int $id): array => ['tmdb_id' => $id, 'media_type' => 'movie'])
            ->all(),
    );

    Log::spy();

    $response = $this->actingAs($user)->getJson(route('recommendations.feed'));

    $response->assertStatus(502)
        ->assertJsonPath('message', 'TMDB could not complete the request. Please try again.');
    Log::shouldHaveReceived('warning')
        ->once()
        ->with('TMDB recommendation lookup failed.', [
            'status' => 502,
            'upstream_status' => 401,
            'upstream_failure' => null,
        ]);
});

it('returns a temporary failure when a pooled recommendation request cannot connect', function () {
    config()->set('services.tmdb.read_access_token', 'test-read-token');
    Http::preventStrayRequests();
    Http::fake([
        'api.themoviedb.org/3/movie/*/recommendations*' => Http::failedConnection(),
    ]);

    $user = User::factory()->create();
    $user->favoriteTitles()->createMany(
        collect(range(1, 10))
            ->map(fn (int $id): array => ['tmdb_id' => $id, 'media_type' => 'movie'])
            ->all(),
    );

    Log::spy();

    $response = $this->actingAs($user)->getJson(route('recommendations.feed'));

    $response->assertStatus(502)
        ->assertJsonPath('message', 'TMDB is temporarily unavailable. Please try again.');
    Log::shouldHaveReceived('warning')
        ->once()
        ->with('TMDB recommendation lookup failed.', [
            'status' => 502,
            'upstream_status' => null,
            'upstream_failure' => ConnectionException::class,
        ]);
});
