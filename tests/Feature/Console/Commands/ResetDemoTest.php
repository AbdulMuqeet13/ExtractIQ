<?php

use App\Actions\Demo\SeedSampleWorkspace;
use App\Models\AiUsageLog;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\BrandingSettings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

it('removes visitors and their data, then re-seeds the admin workspace', function () {
    config(['demo.enabled' => true]);
    $admin = User::factory()->admin()->create();
    app(SeedSampleWorkspace::class)->handle($admin);
    DocumentType::factory()->for($admin)->create(['name' => 'Custom type']);
    $visitor = User::factory()->demo()->create();
    app(SeedSampleWorkspace::class)->handle($visitor);
    $visitorFile = $visitor->documents()->first()->path;
    AiUsageLog::factory()->create(['user_id' => $visitor->id]);

    $this->artisan('demo:reset')->assertSuccessful();

    $this->assertModelMissing($visitor);
    Storage::disk('local')->assertMissing($visitorFile);
    expect($admin->documents()->count())->toBe(12)
        ->and($admin->documentTypes()->pluck('name')->sort()->values()->all())->toBe(['CV / Resume', 'Invoice', 'Receipt'])
        ->and(AiUsageLog::query()->count())->toBe(1);
});

it('refuses to run outside demo mode without --force', function () {
    config(['demo.enabled' => false]);
    $member = User::factory()->create();

    $this->artisan('demo:reset')->assertFailed();

    $this->assertModelExists($member);
});

it('restores default branding only when asked', function () {
    config(['demo.enabled' => true]);
    app(BrandingSettings::class)->update(['brand_name' => 'Client Pitch Co']);

    $this->artisan('demo:reset')->assertSuccessful();
    expect(app(BrandingSettings::class)->all()['brand_name'])->toBe('Client Pitch Co');

    $this->artisan('demo:reset --with-branding')->assertSuccessful();
    app()->forgetScopedInstances();
    expect(app(BrandingSettings::class)->all()['brand_name'])->toBe('ExtractIQ');
});

it('is scheduled to run nightly', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'demo:reset'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 3 * * *');
});
