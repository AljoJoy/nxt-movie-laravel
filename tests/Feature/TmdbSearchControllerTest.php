<?php

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('searches TMDB movie titles without exposing the access token', function () {
    config()->set('services.tmdb.read_access_token', 'test-read-token');
    Http::preventStrayRequests();
    Http::fake([
        'api.themoviedb.org/3/search/movie*' => Http::response([
            'results' => [[
                'id' => 27205,
                'title' => 'Inception',
                'overview' => 'A thief enters dreams.',
                'poster_path' => '/poster.jpg',
                'release_date' => '2010-07-15',
                'vote_average' => 8.4,
            ]],
        ]),
    ]);

    $response = $this->actingAs(User::factory()->create())->getJson(route('tmdb.search', [
        'media_type' => 'movie',
        'query' => 'Inception',
    ]));

    $response->assertOk()
        ->assertJsonPath('results.0.title', 'Inception')
        ->assertJsonMissingPath('results.0.media_type');
    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://api.themoviedb.org/3/search/movie')
        && $request->hasHeader('Authorization', 'Bearer test-read-token')
    );
});

it('returns a setup error when the TMDB access token is missing', function () {
    config()->set('services.tmdb.read_access_token', null);
    Http::preventStrayRequests();

    $response = $this->actingAs(User::factory()->create())->getJson(route('tmdb.search', [
        'media_type' => 'movie',
        'query' => 'Alien',
    ]));

    $response->assertStatus(503)
        ->assertJsonPath('message', 'TMDB is not configured. Add TMDB_API_READ_ACCESS_TOKEN to the server environment.');
});

it('returns an explicit error when TMDB rejects a search request', function () {
    config()->set('services.tmdb.read_access_token', 'test-read-token');
    Http::preventStrayRequests();
    Http::fake([
        'api.themoviedb.org/3/search/tv*' => Http::response([], 429),
    ]);

    $response = $this->actingAs(User::factory()->create())->getJson(route('tmdb.search', [
        'media_type' => 'tv',
        'query' => 'Severance',
    ]));

    $response->assertStatus(502)
        ->assertJsonPath('message', 'TMDB could not complete the request. Please try again.');
});

it('returns an explicit error when TMDB cannot be reached', function () {
    config()->set('services.tmdb.read_access_token', 'test-read-token');
    Http::preventStrayRequests();
    Http::fake([
        'api.themoviedb.org/3/search/movie*' => Http::failedConnection(),
    ]);

    $response = $this->actingAs(User::factory()->create())->getJson(route('tmdb.search', [
        'media_type' => 'movie',
        'query' => 'Arrival',
    ]));

    $response->assertStatus(502)
        ->assertJsonPath('message', 'TMDB is temporarily unavailable. Please try again.');
});
