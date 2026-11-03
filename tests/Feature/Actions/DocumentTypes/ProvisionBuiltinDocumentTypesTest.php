<?php

use App\Actions\DocumentTypes\ProvisionBuiltinDocumentTypes;
use App\Enums\FieldDataType;
use App\Models\User;

it('gives a user their own copy of every built-in type', function () {
    $user = User::factory()->create();

    app(ProvisionBuiltinDocumentTypes::class)->handle($user);

    $documentTypes = $user->documentTypes()->with('fields')->orderBy('id')->get();
    expect($documentTypes->pluck('builtin_key')->all())->toBe(['invoice', 'receipt', 'cv'])
        ->and($documentTypes->pluck('slug')->all())->toBe(['invoice', 'receipt', 'cv-resume']);

    $invoice = $documentTypes->firstWhere('builtin_key', 'invoice');
    expect($invoice->fields->pluck('key')->all())->toBe([
        'supplier_name', 'supplier_address', 'invoice_number', 'invoice_date', 'due_date',
        'purchase_order_number', 'currency', 'subtotal', 'tax', 'total', 'line_items',
    ])
        ->and($invoice->fields->firstWhere('key', 'line_items')->data_type)->toBe(FieldDataType::Table)
        ->and(array_column($invoice->business_rules, 'rule'))->toBe([
            'line_items_sum_to_subtotal',
            'subtotal_plus_tax_equals_total',
            'line_item_quantity_times_unit_price',
        ]);
});

it('does not duplicate built-in types when run again', function () {
    $user = User::factory()->create();
    $provision = app(ProvisionBuiltinDocumentTypes::class);
    $provision->handle($user);

    $provision->handle($user);

    expect($user->documentTypes()->count())->toBe(3);
});

it('keeps each workspace separate', function () {
    [$first, $second] = User::factory()->count(2)->create();
    $provision = app(ProvisionBuiltinDocumentTypes::class);

    $provision->handle($first);
    $provision->handle($second);

    expect($first->documentTypes()->count())->toBe(3)
        ->and($second->documentTypes()->count())->toBe(3);
});
