<?php

use App\Models\AiUsageLog;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Queue::fake();
});

function demoPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('scan.pdf', (string) file_get_contents(base_path('tests/Fixtures/two-page.pdf')));
}

it('caps how many documents a demo account can hold', function () {
    config(['demo.enabled' => true, 'demo.max_documents_per_user' => 3]);
    $user = User::factory()->create();
    Document::factory()->for($user)->count(2)->create();

    $this->actingAs($user)
        ->post(route('documents.store'), ['files' => [demoPdf(), demoPdf()]])
        ->assertSessionHasErrors(['files' => 'This demo account can upload 1 more document.']);

    expect($user->documents()->count())->toBe(2);
});

it('does not cap documents outside demo mode', function () {
    config(['demo.enabled' => false, 'demo.max_documents_per_user' => 1]);
    $user = User::factory()->create();
    Document::factory()->for($user)->create();

    $this->actingAs($user)->post(route('documents.store'), ['files' => [demoPdf()]])->assertSessionHasNoErrors();
});

it('applies the smaller demo file size limit', function () {
    config(['demo.enabled' => true, 'demo.max_file_size_kb' => 50]);

    $this->actingAs(User::factory()->create())
        ->post(route('documents.store'), ['files' => [UploadedFile::fake()->create('big.pdf', 80, 'application/pdf')]])
        ->assertSessionHasErrors(['files.0' => 'Each file must be 50 KB or smaller.']);
});

it('rate limits uploads per user in demo mode', function () {
    config(['demo.enabled' => true, 'demo.rate_limits.actions_per_hour_per_user' => 1]);
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('documents.store'), ['files' => [demoPdf()]]);

    $this->actingAs($user)
        ->from(route('documents.create'))
        ->post(route('documents.store'), ['files' => [demoPdf()]])
        ->assertRedirect(route('documents.create'))
        ->assertInertiaFlash('toast.message', "You're going a little fast for the demo. Please try again in 60 minutes.");

    expect($user->documents()->count())->toBe(1);
});

it('tells signed in users when the ai budget is spent', function () {
    config(['demo.enabled' => true, 'demo.daily_ai_spend_cap_usd' => 1]);
    AiUsageLog::factory()->create(['estimated_cost' => 1.5]);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('demo', ['enabled' => true, 'aiPaused' => true]));
});
