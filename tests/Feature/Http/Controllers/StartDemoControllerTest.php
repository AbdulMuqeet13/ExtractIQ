<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

it('creates a throwaway workspace with sample documents and signs the visitor in', function () {
    config(['demo.enabled' => true]);

    $this->post(route('demo.start'))
        ->assertRedirect(route('dashboard'))
        ->assertInertiaFlash('toast.message', 'Welcome! This workspace is yours to explore. It resets every night.');

    $visitor = User::query()->sole();
    expect($visitor->is_demo)->toBeTrue()
        ->and($visitor->isAdmin())->toBeFalse()
        ->and($visitor->email)->toEndWith('@demo.extractiq.test')
        ->and($visitor->documents()->count())->toBe(12);
    $this->assertAuthenticatedAs($visitor);
});

it('is unavailable outside demo mode', function () {
    config(['demo.enabled' => false]);

    $this->post(route('demo.start'))->assertNotFound();

    expect(User::query()->count())->toBe(0);
});

it('limits how many demo accounts one address can create', function () {
    config(['demo.enabled' => true, 'demo.rate_limits.demo_accounts_per_hour_per_ip' => 2]);

    foreach (range(1, 2) as $attempt) {
        $this->post(route('demo.start'));
        auth()->logout();
    }

    $this->from('/')
        ->post(route('demo.start'))
        ->assertRedirect('/')
        ->assertInertiaFlash('toast.message', "You're going a little fast for the demo. Please try again in 60 minutes.");

    expect(User::query()->count())->toBe(2);
});
