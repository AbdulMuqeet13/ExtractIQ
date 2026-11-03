<?php

use App\Actions\DocumentTypes\ProvisionBuiltinDocumentTypes;
use App\Models\User;
use App\Services\Demo\SampleDocuments;
use App\Services\DocumentTypes\BusinessRuleChecker;
use App\Services\DocumentTypes\RuleViolation;
use Carbon\CarbonImmutable;

it('keeps every sample\'s numbers consistent except the deliberate mismatch', function () {
    $user = User::factory()->create();
    app(ProvisionBuiltinDocumentTypes::class)->handle($user);
    $types = $user->documentTypes()->get()->keyBy('builtin_key');

    $violations = collect(app(SampleDocuments::class)->all())
        ->mapWithKeys(fn (array $sample) => [$sample['key'] => array_map(
            fn (RuleViolation $violation) => $violation->message,
            app(BusinessRuleChecker::class)->check($types[$sample['type']], $sample['values']),
        )])
        ->filter();

    expect($violations->all())->toBe([
        'invoice-kestrel' => ['Line items add up to 2,652.40, but the subtotal is 2,742.40 (difference 90.00).'],
    ]);
});

it('only uses fictional .test email domains', function () {
    $emails = collect(app(SampleDocuments::class)->all())->pluck('values.email')->filter();

    expect($emails)->not->toBeEmpty()
        ->each->toEndWith('.test');
});

it('keeps sample dates relative to today', function () {
    $today = CarbonImmutable::parse('2026-07-15');

    $halvorsen = collect(app(SampleDocuments::class)->all($today))->firstWhere('key', 'invoice-halvorsen');

    expect($halvorsen['values']['invoice_date'])->toBe('2026-07-04')
        ->and($halvorsen['values']['due_date'])->toBe('2026-08-03');
});

it('gives the corrected samples a misread value that differs from the truth', function () {
    foreach (range(0, 40) as $offset) {
        $today = CarbonImmutable::parse('2026-01-01')->addDays($offset * 9);
        $brightwater = collect(app(SampleDocuments::class)->all($today))->firstWhere('key', 'invoice-brightwater');

        expect($brightwater['ai_values']['invoice_date'])->not->toBe($brightwater['values']['invoice_date']);
    }
});
