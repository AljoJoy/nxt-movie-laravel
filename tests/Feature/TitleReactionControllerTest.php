<?php

use App\Models\User;

it('updates the signed-in user reaction for a title', function () {
    $user = User::factory()->create();
    $reaction = $user->titleReactions()->create([
        'tmdb_id' => 320,
        'media_type' => 'tv',
        'reaction' => 'like',
    ]);

    $response = $this->actingAs($user)
        ->from(route('recommendations.index'))
        ->post(route('reactions.store'), [
            'tmdb_id' => 320,
            'media_type' => 'tv',
            'reaction' => 'dislike',
        ]);

    $response->assertRedirect(route('recommendations.index'));
    $this->assertDatabaseCount('title_reactions', 1);
    $this->assertDatabaseHas('title_reactions', [
        'id' => $reaction->id,
        'user_id' => $user->id,
        'tmdb_id' => 320,
        'media_type' => 'tv',
        'reaction' => 'dislike',
    ]);
});

it('does not allow a favorite title to be rated', function () {
    $user = User::factory()->create();
    $user->favoriteTitles()->create([
        'tmdb_id' => 450,
        'media_type' => 'movie',
    ]);

    $response = $this->actingAs($user)
        ->from(route('recommendations.index'))
        ->post(route('reactions.store'), [
            'tmdb_id' => 450,
            'media_type' => 'movie',
            'reaction' => 'like',
        ]);

    $response->assertSessionHasErrors('tmdb_id');
    $this->assertDatabaseCount('title_reactions', 0);
});
