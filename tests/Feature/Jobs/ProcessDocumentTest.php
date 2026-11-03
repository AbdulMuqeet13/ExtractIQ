<?php

use App\Actions\Documents\ExtractDocument;
use App\Actions\DocumentTypes\ProvisionBuiltinDocumentTypes;
use App\Enums\AiFeature;
use App\Enums\Confidence;
use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\AiUsageLog;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Drivers\FakeAiClient;
use App\Services\AI\Exceptions\AiRateLimitedException;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function field(mixed $value, string $confidence = 'high', ?string $snippet = null): array
{
    return ['value' => $value, 'confidence' => $confidence, 'source_snippet' => $snippet];
}

/**
 * An answer for every built-in invoice field. Line items sum to 1,000 while
 * the subtotal says 1,050 so the business rule fires.
 */
function invoiceExtraction(array $overrides = []): array
{
    return [
        'supplier_name' => field('Halvorsen Industrial Supply', 'high', 'Halvorsen Industrial Supply Ltd'),
        'supplier_address' => field('12 Quarry Lane, Brightfield'),
        'invoice_number' => field('INV-20931', 'high', 'Invoice No. INV-20931'),
        'invoice_date' => field('14 March 2026', 'medium'),
        'due_date' => field(null, 'low'),
        'purchase_order_number' => field(null),
        'currency' => field('USD'),
        'subtotal' => field(1050),
        'tax' => field(210),
        'total' => field(1260),
        'line_items' => field([
            ['description' => 'Pallet racking', 'quantity' => 4, 'unit_price' => 212.5, 'amount' => 850],
            ['description' => 'Installation', 'quantity' => 1, 'unit_price' => 150, 'amount' => 150],
        ]),
        ...$overrides,
    ];
}

function workspaceWithBuiltins(): User
{
    $user = User::factory()->create();
    app(ProvisionBuiltinDocumentTypes::class)->handle($user);

    return $user;
}

function queuedDocument(User $user, ?DocumentType $documentType = null, array $attributes = []): Document
{
    Storage::disk('local')->put("documents/{$user->id}/invoice.pdf", file_get_contents(base_path('tests/Fixtures/two-page.pdf')));

    return Document::factory()->for($user)->create([
        'document_type_id' => $documentType?->id,
        'path' => "documents/{$user->id}/invoice.pdf",
        'original_name' => 'invoice.pdf',
        ...$attributes,
    ]);
}

/**
 * @param  Closure(AiRequest, StructuredOutput): array  $responder
 */
function fakeAiResponds(Closure $responder): void
{
    app(FakeAiClient::class)->respondToStructuredUsing($responder);
}

it('extracts, normalises and checks an invoice ready for review', function () {
    $user = workspaceWithBuiltins();
    $invoiceType = $user->documentTypes()->where('builtin_key', 'invoice')->sole();
    $document = queuedDocument($user, $invoiceType);
    fakeAiResponds(fn () => invoiceExtraction());

    ProcessDocument::dispatchSync($document);

    $document->refresh();
    expect($document->status)->toBe(DocumentStatus::NeedsReview)
        ->and($document->attempts)->toBe(1)
        ->and($document->processed_at)->not->toBeNull();

    $fields = $document->extractedFields->keyBy('key');
    expect($fields)->toHaveCount(11)
        ->and($fields['subtotal']->value)->toEqual(1050)
        ->and($fields['invoice_date']->value)->toBe('2026-03-14')
        ->and($fields['invoice_date']->confidence)->toBe(Confidence::Medium)
        ->and($fields['invoice_number']->source_snippet)->toBe('Invoice No. INV-20931')
        ->and($fields['line_items']->value)->toHaveCount(2)
        ->and($fields['line_items']->columns)->toHaveCount(4)
        ->and($fields['subtotal']->ai_value)->toEqual(1050)
        ->and($fields['subtotal']->issues)->toBe(['Line items add up to 1,000.00, but the subtotal is 1,050.00 (difference 50.00).']);

    expect(array_column($document->validation_issues, 'message'))->toBe([
        'Line items add up to 1,000.00, but the subtotal is 1,050.00 (difference 50.00).',
    ]);
    expect(AiUsageLog::query()->pluck('feature')->all())->toBe([AiFeature::Extraction])
        ->and(AiUsageLog::query()->sole()->user_id)->toBe($user->id);
});

it('flags required fields the AI could not find', function () {
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user, $user->documentTypes()->where('builtin_key', 'invoice')->sole());
    fakeAiResponds(fn () => invoiceExtraction(['invoice_number' => field(null, 'low'), 'subtotal' => field(1000)]));

    ProcessDocument::dispatchSync($document);

    $document->refresh();
    expect($document->validation_issues)->toBe([
        ['type' => 'field', 'message' => 'Invoice number is required but was not found.', 'fields' => ['invoice_number'], 'rows' => []],
        ['type' => 'rule', 'rule' => 'subtotal_plus_tax_equals_total', 'message' => 'Subtotal 1,000.00 + tax 210.00 = 1,210.00, but the total is 1,260.00.', 'fields' => ['subtotal', 'tax', 'total'], 'rows' => []],
    ]);
});

it('detects the document type before extracting when none was chosen', function () {
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user);
    fakeAiResponds(fn (AiRequest $request, StructuredOutput $output) => $request->feature === AiFeature::Classification
        ? ['document_type' => 'invoice', 'confidence' => 'high', 'reason' => 'It has an invoice number and totals.']
        : invoiceExtraction());

    ProcessDocument::dispatchSync($document);

    $document->refresh();
    expect($document->documentType->builtin_key)->toBe('invoice')
        ->and($document->was_auto_detected)->toBeTrue()
        ->and($document->classification_confidence)->toBe(Confidence::High)
        ->and($document->status)->toBe(DocumentStatus::NeedsReview);
    expect(AiUsageLog::query()->orderBy('id')->pluck('feature')->all())->toBe([AiFeature::Classification, AiFeature::Extraction]);
});

it('fails with a clear message when the type cannot be detected', function () {
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user);
    fakeAiResponds(fn () => ['document_type' => 'unknown', 'confidence' => 'low', 'reason' => 'It is a restaurant menu.']);

    ProcessDocument::dispatchSync($document);

    expect($document->refresh())
        ->status->toBe(DocumentStatus::Failed)
        ->document_type_id->toBeNull()
        ->error_message->toBe('We could not tell what kind of document this is. Choose a document type and process it again.');
});

it('repairs output that does not match the schema', function () {
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user, $user->documentTypes()->where('builtin_key', 'invoice')->sole());
    fakeAiResponds(fn (AiRequest $request) => $request->feature === AiFeature::Repair
        ? invoiceExtraction()
        : invoiceExtraction(['total' => ['value' => 1260]]));

    ProcessDocument::dispatchSync($document);

    expect($document->refresh()->status)->toBe(DocumentStatus::NeedsReview);
    expect(AiUsageLog::query()->orderBy('id')->pluck('feature')->all())->toBe([AiFeature::Extraction, AiFeature::Repair]);
});

it('includes the validation errors in the repair request', function () {
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user, $user->documentTypes()->where('builtin_key', 'invoice')->sole());
    $repairPrompt = null;
    fakeAiResponds(function (AiRequest $request) use (&$repairPrompt) {
        if ($request->feature === AiFeature::Repair) {
            $repairPrompt = $request->messages[2]->parts[0];

            return invoiceExtraction();
        }

        return invoiceExtraction(['total' => ['value' => 1260]]);
    });

    ProcessDocument::dispatchSync($document);

    expect($repairPrompt)->toContain('root.total.confidence is missing');
});

it('fails after one unsuccessful repair', function () {
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user, $user->documentTypes()->where('builtin_key', 'invoice')->sole());
    fakeAiResponds(fn () => invoiceExtraction(['total' => ['value' => 'twelve hundred']]));

    ProcessDocument::dispatchSync($document);

    expect($document->refresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toBe('The AI answer did not match this document type after a retry. Try processing it again.');
    expect(AiUsageLog::query()->count())->toBe(2);
});

it('refuses documents over the page limit without calling the AI', function () {
    config(['extractiq.uploads.max_pages' => 1]);
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user, $user->documentTypes()->where('builtin_key', 'invoice')->sole(), ['page_count' => 2]);

    ProcessDocument::dispatchSync($document);

    expect($document->refresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toBe('This document has 2 pages. Documents can have at most 1 pages.');
    expect(AiUsageLog::query()->count())->toBe(0);
});

it('marks the document failed when the daily ai budget is spent', function () {
    config(['demo.enabled' => true, 'demo.daily_ai_spend_cap_usd' => 1]);
    AiUsageLog::factory()->create(['estimated_cost' => 2]);
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user, $user->documentTypes()->where('builtin_key', 'invoice')->sole());

    ProcessDocument::dispatchSync($document);

    expect($document->refresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toBe("Today's AI demo budget has been used up. AI features will be back tomorrow. Everything else keeps working.");
});

it('lets the queue retry transient ai failures', function () {
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user, $user->documentTypes()->where('builtin_key', 'invoice')->sole());
    fakeAiResponds(fn () => throw AiRateLimitedException::afterRetries('Anthropic', 4));

    expect(fn () => (new ProcessDocument($document))->handle(app(ExtractDocument::class)))
        ->toThrow(AiRateLimitedException::class);

    expect($document->refresh()->status)->toBe(DocumentStatus::Processing);
});

it('records a friendly message when the job finally fails', function () {
    $document = Document::factory()->status(DocumentStatus::Processing)->create();

    (new ProcessDocument($document))->failed(AiRateLimitedException::afterRetries('Anthropic', 4));

    expect($document->refresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toBe('The AI service is busy right now. Please try again in a minute.');
});

it('replaces earlier results when a document is processed again', function () {
    $user = workspaceWithBuiltins();
    $document = queuedDocument($user, $user->documentTypes()->where('builtin_key', 'invoice')->sole());
    fakeAiResponds(fn () => invoiceExtraction());
    ProcessDocument::dispatchSync($document);
    fakeAiResponds(fn () => invoiceExtraction(['supplier_name' => field('Quarry Lane Tools')]));

    ProcessDocument::dispatchSync($document->refresh());

    expect($document->extractedFields()->count())->toBe(11)
        ->and($document->extractedFields()->where('key', 'supplier_name')->sole()->value)->toBe('Quarry Lane Tools');
});
