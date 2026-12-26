<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;

it('registers a user and redirects to favorite onboarding', function () {
    Event::fake([Registered::class]);

    $response = $this->post(route('register.store'), [
        'name' => 'Avery Viewer',
        'email' => 'avery@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ]);

    $response->assertRedirect(route('onboarding.show'));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'name' => 'Avery Viewer',
        'email' => 'avery@example.com',
    ]);
    Event::assertDispatched(Registered::class);
});

it('requires confirmation before creating an account', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Avery Viewer',
        'email' => 'avery@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'different-password',
    ]);

    $response->assertSessionHasErrors('password');
    $this->assertDatabaseMissing('users', ['email' => 'avery@example.com']);
    $this->assertGuest();
});

it('logs in a registered user and directs them to onboarding', function () {
    $user = User::factory()->create([
        'email' => 'viewer@example.com',
        'password' => 'correct-horse-battery',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'viewer@example.com',
        'password' => 'correct-horse-battery',
    ]);

    $response->assertRedirect(route('onboarding.show'));
    $this->assertAuthenticatedAs($user);
});

it('rejects guests from the recommendation feed', function () {
    $response = $this->get(route('recommendations.index'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});
