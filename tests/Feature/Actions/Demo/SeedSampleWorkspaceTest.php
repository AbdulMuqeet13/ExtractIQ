<?php

use App\Actions\Demo\SeedSampleWorkspace;
use App\Enums\DocumentStatus;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

it('fills a workspace with pre-extracted samples in mixed review states', function () {
    $user = User::factory()->create();

    app(SeedSampleWorkspace::class)->handle($user);

    $documents = $user->documents()->with('documentType')->get()->keyBy('original_name');
    expect($documents)->toHaveCount(12)
        ->and($documents->countBy(fn ($document) => $document->status->value)->sortKeys()->all())->toBe([
            'approved' => 5,
            'needs_review' => 6,
            'rejected' => 1,
        ])
        ->and($documents->every->is_sample)->toBeTrue()
        ->and($user->documentTypes()->count())->toBe(3);

    $kestrel = $documents['Kestrel-Logistics-KL-1093.pdf'];
    expect(array_column($kestrel->validation_issues, 'rule'))->toBe(['line_items_sum_to_subtotal']);

    $nordlicht = $documents['Nordlicht-Kaffeeroesterei-scan.pdf'];
    expect(array_column($nordlicht->validation_issues, 'message'))->toBe(['Invoice number is required but was not found.']);

    $ridgeback = $documents['Ridgeback-Software-RS-2026-118.pdf'];
    $tax = $ridgeback->extractedFields()->where('key', 'tax')->sole();
    expect($ridgeback->status)->toBe(DocumentStatus::Approved)
        ->and($ridgeback->reviewed_by)->toBe($user->id)
        ->and($tax->was_edited)->toBeTrue()
        ->and($tax->ai_value)->toEqual(601)
        ->and($tax->value)->toEqual(610);

    expect($documents['Orchid-Lane-Catering-OLC-332.pdf']->rejection_reason)->toBe('Duplicate of another document');
    Storage::disk('local')->assertExists($kestrel->path);
    expect(Storage::disk('local')->get($kestrel->path))->toStartWith('%PDF');
});

it('gives each workspace its own copy of the files', function () {
    [$first, $second] = User::factory()->count(2)->create();

    app(SeedSampleWorkspace::class)->handle($first);
    app(SeedSampleWorkspace::class)->handle($second);

    expect($first->documents()->pluck('path')->intersect($second->documents()->pluck('path')))->toBeEmpty();
});
