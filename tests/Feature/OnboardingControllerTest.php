<?php

use App\Models\User;

it('saves exactly five movies and five series for the signed-in user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->put(route('onboarding.store'), [
        'movies' => [1, 2, 3, 4, 5],
        'series' => [11, 12, 13, 14, 15],
    ]);

    $response->assertRedirect(route('recommendations.index'));
    $this->assertDatabaseCount('favorite_titles', 10);
    $this->assertDatabaseHas('favorite_titles', [
        'user_id' => $user->id,
        'tmdb_id' => 1,
        'media_type' => 'movie',
    ]);
    $this->assertDatabaseHas('favorite_titles', [
        'user_id' => $user->id,
        'tmdb_id' => 15,
        'media_type' => 'tv',
    ]);
});

it('rejects an incomplete set of favorites without saving any titles', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->put(route('onboarding.store'), [
        'movies' => [1, 2, 3, 4],
        'series' => [11, 12, 13, 14, 15],
    ]);

    $response->assertSessionHasErrors('movies');
    $this->assertDatabaseCount('favorite_titles', 0);
});

it('rejects duplicate movie favorites', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->put(route('onboarding.store'), [
        'movies' => [1, 1, 2, 3, 4],
        'series' => [11, 12, 13, 14, 15],
    ]);

    $response->assertSessionHasErrors('movies.1');
    $this->assertDatabaseCount('favorite_titles', 0);
});
