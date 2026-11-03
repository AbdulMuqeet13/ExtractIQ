<?php

use App\Models\User;
use App\Services\BrandingSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
});

function validBrandingPayload(array $overrides = []): array
{
    return [
        'brand_name' => 'Northwind Ledger',
        'primary_color' => '#0ea5e9',
        'support_email' => 'help@northwind-ledger.test',
        ...$overrides,
    ];
}

describe('edit', function () {
    it('redirects guests to the login page', function () {
        $this->get(route('branding.edit'))->assertRedirect(route('login'));
    });

    it('forbids members from viewing branding settings', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('branding.edit'))
            ->assertForbidden();
    });

    it('renders the current branding for admins', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('branding.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/branding')
                ->where('branding.brand_name', 'ExtractIQ')
                ->where('branding.logo_url', null));
    });
});

describe('update', function () {
    it('forbids members from changing branding', function () {
        $this->actingAs(User::factory()->create())
            ->put(route('branding.update'), validBrandingPayload())
            ->assertForbidden();

        $this->assertDatabaseMissing('settings', ['key' => 'brand_name']);
    });

    it('saves branding and shares it with every page', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('branding.update'), validBrandingPayload([
                'logo' => UploadedFile::fake()->image('logo.png', 160, 40),
            ]))
            ->assertRedirect()
            ->assertInertiaFlash('toast.message', 'Branding updated.');

        $logoPath = app(BrandingSettings::class)->all()['logo_path'];
        Storage::disk('public')->assertExists($logoPath);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('brand.name', 'Northwind Ledger')
                ->where('brand.primaryColor', '#0ea5e9')
                ->where('brand.supportEmail', 'help@northwind-ledger.test')
                ->where('brand.logoUrl', Storage::disk('public')->url($logoPath)));
    });

    it('deletes the previous logo when a new one is uploaded', function () {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put(route('branding.update'), validBrandingPayload([
            'logo' => UploadedFile::fake()->image('first.png'),
        ]));
        $firstLogoPath = app(BrandingSettings::class)->all()['logo_path'];

        $this->actingAs($admin)->put(route('branding.update'), validBrandingPayload([
            'logo' => UploadedFile::fake()->image('second.png'),
        ]));

        Storage::disk('public')->assertMissing($firstLogoPath);
        Storage::disk('public')->assertExists(app(BrandingSettings::class)->all()['logo_path']);
    });

    it('removes the logo when requested', function () {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put(route('branding.update'), validBrandingPayload([
            'logo' => UploadedFile::fake()->image('logo.png'),
        ]));
        $logoPath = app(BrandingSettings::class)->all()['logo_path'];

        $this->actingAs($admin)->put(route('branding.update'), validBrandingPayload([
            'remove_logo' => true,
        ]));

        Storage::disk('public')->assertMissing($logoPath);
        expect(app(BrandingSettings::class)->logoUrl())->toBeNull();
    });

    it('rejects a primary color that is not a six digit hex value', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('branding.update'), validBrandingPayload(['primary_color' => 'blue']))
            ->assertSessionHasErrors([
                'primary_color' => 'The primary color must be a hex color such as #4f46e5.',
            ]);

        $this->assertDatabaseMissing('settings', ['key' => 'primary_color']);
    });

    it('rejects an svg logo', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('branding.update'), validBrandingPayload([
                'logo' => UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'),
            ]))
            ->assertSessionHasErrors('logo');
    });

    it('requires a brand name and support email', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('branding.update'), ['primary_color' => '#0ea5e9'])
            ->assertSessionHasErrors(['brand_name', 'support_email']);
    });
});
