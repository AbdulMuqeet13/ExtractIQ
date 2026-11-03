<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('canResetPassword', true)
            ->where('canRegister', true));
});

it('logs users in and sends them to the dashboard', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('rejects an incorrect password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

it('registers new users as members with the built-in document types', function () {
    $this->post(route('register.store'), [
        'name' => 'Priya Halvorsen',
        'email' => 'priya@brightfield.test',
        'password' => 'a-strong-password',
        'password_confirmation' => 'a-strong-password',
    ])->assertRedirect(route('dashboard'));

    $user = User::query()->where('email', 'priya@brightfield.test')->sole();
    expect($user->role)->toBe(UserRole::Member)
        ->and($user->is_demo)->toBeFalse()
        ->and($user->documentTypes()->orderBy('id')->pluck('builtin_key')->all())->toBe(['invoice', 'receipt', 'cv']);
    $this->assertAuthenticatedAs($user);
});

it('redirects guests away from the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('renders the dashboard for signed in users', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('dashboard'));
});
