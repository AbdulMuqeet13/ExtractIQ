<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the profile settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/profile'));
});

it('updates the profile through fortify', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('user-profile-information.update'), [
            'name' => 'Marguerite Osei',
            'email' => 'marguerite@tallowbrook.test',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())
        ->name->toBe('Marguerite Osei')
        ->email->toBe('marguerite@tallowbrook.test');
});
