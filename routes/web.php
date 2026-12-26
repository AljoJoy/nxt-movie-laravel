<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\TitleReactionController;
use App\Http\Controllers\TmdbSearchController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        $hasCompletedOnboarding = Auth::user()
            ->favoriteTitles()
            ->count() === 10;

        return redirect()->route($hasCompletedOnboarding ? 'recommendations.index' : 'onboarding.show');
    }

    return inertia('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::put('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::get('/tmdb/search', [TmdbSearchController::class, 'index'])
        ->middleware('throttle:30,1')
        ->name('tmdb.search');

    Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
    Route::get('/recommendations/feed', [RecommendationController::class, 'feed'])
        ->middleware('throttle:30,1')
        ->name('recommendations.feed');

    Route::post('/reactions', [TitleReactionController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('reactions.store');
});
