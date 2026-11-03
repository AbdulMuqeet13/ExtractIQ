<?php

use App\Models\User;
use App\Services\BrandingSettings;
use Inertia\Testing\AssertableInertia as Assert;

it('shares the default branding with guests', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('brand.name', 'ExtractIQ')
            ->where('brand.primaryColor', '#4f46e5')
            ->where('brand.logoUrl', null)
            ->where('auth.user', null));
});

it('picks readable text for the primary color', function (string $primaryColor, string $expectedForeground) {
    app(BrandingSettings::class)->update(['primary_color' => $primaryColor]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('brand.primaryForeground', $expectedForeground));
})->with([
    'dark indigo' => ['#4f46e5', '#ffffff'],
    'near black' => ['#0f172a', '#ffffff'],
    'bright yellow' => ['#facc15', '#111827'],
    'white' => ['#ffffff', '#111827'],
]);

it('shares the signed in user without sensitive attributes', function () {
    $user = User::factory()->admin()->create(['name' => 'Ada Pembroke']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', [
                'id' => $user->id,
                'name' => 'Ada Pembroke',
                'email' => $user->email,
                'role' => 'admin',
                'isAdmin' => true,
                'isDemo' => false,
            ]));
});

it('falls back to the default color when the configured color is invalid', function () {
    config(['extractiq.branding.primary_color' => '']);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('brand.primaryColor', '#4f46e5'));
});
