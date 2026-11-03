<?php

use App\Actions\Documents\UpdateExtractedFields;

it('records the original issues for an unedited document', function () {
    $document = reviewableInvoice();

    expect(array_column($document->validation_issues, 'message'))
        ->toBe(['Line items add up to 1,000.00, but the subtotal is 1,050.00 (difference 50.00).']);
});

it('normalises edits, marks them as edited and clears fixed checks', function () {
    $document = reviewableInvoice();

    app(UpdateExtractedFields::class)->handle($document, ['subtotal' => '1,000.00', 'total' => '1,210.00']);

    $fields = $document->refresh()->extractedFields->keyBy('key');
    expect($fields['subtotal']->value)->toEqual(1000)
        ->and($fields['subtotal']->was_edited)->toBeTrue()
        ->and($fields['subtotal']->issues)->toBe([])
        ->and($fields['tax']->was_edited)->toBeFalse()
        ->and($document->validation_issues)->toBe([]);
});

it('treats an edit back to the extracted value as unedited', function () {
    $document = reviewableInvoice();
    app(UpdateExtractedFields::class)->handle($document, ['tax' => 0]);

    app(UpdateExtractedFields::class)->handle($document->refresh(), ['tax' => '210']);

    expect($document->extractedFields()->where('key', 'tax')->sole()->was_edited)->toBeFalse();
});

it('flags a required field cleared during review', function () {
    $document = reviewableInvoice();

    app(UpdateExtractedFields::class)->handle($document, ['invoice_number' => '  ']);

    expect(array_column($document->refresh()->validation_issues, 'message'))
        ->toContain('Invoice number is required but was not found.');
});

it('checks edited line items against the subtotal', function () {
    $document = reviewableInvoice();

    app(UpdateExtractedFields::class)->handle($document, ['line_items' => [
        ['description' => 'Pallet racking', 'quantity' => '4', 'unit_price' => '212.50', 'amount' => '850.00'],
        ['description' => 'Installation', 'quantity' => '1', 'unit_price' => '200', 'amount' => '200.00'],
    ]]);

    $document->refresh();
    expect($document->validation_issues)->toBe([])
        ->and($document->extractedFields()->where('key', 'line_items')->sole()->value[1]['amount'])->toEqual(200);
});

it('ignores keys that are not fields of the document', function () {
    $document = reviewableInvoice();

    app(UpdateExtractedFields::class)->handle($document, ['bank_account' => '12-34-56']);

    expect($document->extractedFields()->where('key', 'bank_account')->exists())->toBeFalse();
});
