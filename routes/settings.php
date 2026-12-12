<?php

use Illuminate\Support\Facades\Route;

$settingsMiddleware = ['auth'];

if (config('fortify.require_email_verification')) {
    $settingsMiddleware[] = 'verified';
}

$settingsMiddleware[] = 'resolve-company';
$settingsMiddleware[] = 'company.access';
$settingsMiddleware[] = 'role:admin';

Route::middleware($settingsMiddleware)->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');

    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});
