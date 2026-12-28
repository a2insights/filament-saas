<?php

use A2Insights\FilamentSaas\Enhancements\Http\Controllers\LocalRuntimeControlController;
use A2Insights\FilamentSaas\Settings\Settings;
use A2Insights\FilamentSaas\User\Http\UserPreferenceController;
use Illuminate\Support\Facades\Route;

Route::get('robots.txt', function () {
    $settings = app(Settings::class);
    $currentDomain = request()->getHost();
    $allowedDomains = config('filament-saas.robots_allowed_domains', []);

    if (! in_array($currentDomain, $allowedDomains)) {
        return response("User-agent: *\nDisallow: /", 200)
            ->header('Content-Type', 'text/plain');
    }

    $robots = $settings->robots;

    if (! empty($robots)) {
        return response($robots, 200)
            ->header('Content-Type', 'text/plain');
    }

    if (file_exists(public_path('robots.default.txt'))) {
        return response(file_get_contents(public_path('robots.default.txt')), 200)
            ->header('Content-Type', 'text/plain');
    }

    return response("User-agent: *\nDisallow:", 200)
        ->header('Content-Type', 'text/plain');
});

Route::middleware(['web', 'auth'])->post('/user-preferences/update', [UserPreferenceController::class, 'update'])
    ->name('user-preferences.update');

if (app()->environment('local')) {
    Route::middleware(['web'])->post('/_local/runtime-controls/{service}/toggle', [LocalRuntimeControlController::class, 'toggle'])
        ->whereIn('service', ['schedule', 'horizon'])
        ->name('filament-saas.local-runtime-controls.toggle');
}
