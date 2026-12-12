<?php

use App\Models\User;
use Database\Seeders\DemoResetSeeder;

test('guest can view demo workspace without password when demo is enabled', function () {
    $this->seed(DemoResetSeeder::class);
    config(['demo.reset_enabled' => true]);

    $response = $this->post(route('demo.view'));

    $response->assertRedirect(route('dashboard', absolute: false));

    $demoUser = User::query()->where('email', 'admin@ranta.test')->firstOrFail();
    $this->assertAuthenticatedAs($demoUser);
    expect($demoUser->currentCompany?->is_demo)->toBeTrue();

    $this->get(route('dashboard'))->assertOk();
});

test('demo view verifies the demo user if needed', function () {
    $this->seed(DemoResetSeeder::class);
    config(['demo.reset_enabled' => true]);

    $demoUser = User::query()->where('email', 'admin@ranta.test')->firstOrFail();
    $demoUser->forceFill(['email_verified_at' => null])->save();

    $this->post(route('demo.view'))
        ->assertRedirect(route('dashboard', absolute: false));

    $demoUser->refresh();
    $this->assertAuthenticatedAs($demoUser);
    expect($demoUser->email_verified_at)->not->toBeNull();
    $this->get(route('dashboard'))->assertOk();
});

test('demo view is unavailable when demo mode is disabled', function () {
    $this->seed(DemoResetSeeder::class);
    config(['demo.reset_enabled' => false]);

    $this->post(route('demo.view'))->assertNotFound();
    $this->assertGuest();
});

test('demo view is unavailable when no demo company exists', function () {
    config(['demo.reset_enabled' => true]);

    $this->post(route('demo.view'))->assertNotFound();
    $this->assertGuest();
});

test('demo view does not log in non-demo users', function () {
    $this->seed(DemoResetSeeder::class);
    config(['demo.reset_enabled' => true]);

    $nonDemo = tenantUser('real-owner@test.com');
    expect($nonDemo->currentCompany?->is_demo)->toBeFalse();

    $this->post(route('demo.view'));

    $demoUser = User::query()->where('email', 'admin@ranta.test')->firstOrFail();
    $this->assertAuthenticatedAs($demoUser);
    $this->assertAuthenticated();
    expect(auth()->id())->not->toBe($nonDemo->id);
});
