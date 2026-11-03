<?php

use App\Actions\Documents\UpdateExtractedFields;
use App\Actions\DocumentTypes\ProvisionBuiltinDocumentTypes;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentTypeField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * A reviewable invoice whose line items (1,000) disagree with its subtotal (1,050).
 */
function reviewableInvoice(?User $user = null, array $values = []): Document
{
    $user ??= User::factory()->create();
    app(ProvisionBuiltinDocumentTypes::class)->handle($user);
    $invoiceType = $user->documentTypes()->where('builtin_key', 'invoice')->with('fields')->sole();
    $document = Document::factory()->for($user)->status(DocumentStatus::NeedsReview)->create(['document_type_id' => $invoiceType->id]);

    $values = [
        'supplier_name' => 'Halvorsen Industrial Supply',
        'invoice_number' => 'INV-20931',
        'invoice_date' => '2026-03-14',
        'currency' => 'USD',
        'subtotal' => 1050.0,
        'tax' => 210.0,
        'total' => 1260.0,
        'line_items' => [
            ['description' => 'Pallet racking', 'quantity' => 4, 'unit_price' => 212.5, 'amount' => 850.0],
            ['description' => 'Installation', 'quantity' => 1, 'unit_price' => 150.0, 'amount' => 150.0],
        ],
        ...$values,
    ];

    $invoiceType->fields->each(fn (DocumentTypeField $field) => $document->extractedFields()->create([
        'document_type_field_id' => $field->id,
        'key' => $field->key,
        'label' => $field->label,
        'data_type' => $field->data_type,
        'position' => $field->position,
        'columns' => $field->columns,
        'ai_value' => $values[$field->key] ?? null,
        'value' => $values[$field->key] ?? null,
        'confidence' => 'high',
    ]));

    app(UpdateExtractedFields::class)->handle($document);

    return $document->refresh();
}
