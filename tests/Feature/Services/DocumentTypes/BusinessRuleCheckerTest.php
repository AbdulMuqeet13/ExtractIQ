<?php

use App\Enums\BusinessRule;
use App\Models\DocumentType;
use App\Services\DocumentTypes\BusinessRuleChecker;
use App\Services\DocumentTypes\RuleViolation;

function invoiceRules(): DocumentType
{
    return new DocumentType(['business_rules' => [
        ['rule' => 'line_items_sum_to_subtotal', 'fields' => ['line_items' => 'line_items', 'amount_column' => 'amount', 'subtotal' => 'subtotal']],
        ['rule' => 'subtotal_plus_tax_equals_total', 'fields' => ['subtotal' => 'subtotal', 'tax' => 'tax', 'total' => 'total']],
        ['rule' => 'line_item_quantity_times_unit_price', 'fields' => ['line_items' => 'line_items', 'quantity_column' => 'quantity', 'unit_price_column' => 'unit_price', 'amount_column' => 'amount']],
    ]]);
}

function consistentInvoice(array $overrides = []): array
{
    return [
        'line_items' => [
            ['description' => 'Pallet racking', 'quantity' => 4, 'unit_price' => 212.5, 'amount' => 850.0],
            ['description' => 'Installation', 'quantity' => 1, 'unit_price' => 150, 'amount' => 150.0],
        ],
        'subtotal' => 1000.0,
        'tax' => 200.0,
        'total' => 1200.0,
        ...$overrides,
    ];
}

function violationMessages(array $values): array
{
    return array_map(
        fn (RuleViolation $violation) => $violation->message,
        app(BusinessRuleChecker::class)->check(invoiceRules(), $values),
    );
}

it('passes a consistent invoice', function () {
    expect(violationMessages(consistentInvoice()))->toBe([]);
});

it('flags line items that do not add up to the subtotal', function () {
    $violations = app(BusinessRuleChecker::class)->check(invoiceRules(), consistentInvoice(['subtotal' => 1050.0, 'total' => 1250.0]));

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->rule)->toBe(BusinessRule::LineItemsSumToSubtotal)
        ->and($violations[0]->message)->toBe('Line items add up to 1,000.00, but the subtotal is 1,050.00 (difference 50.00).')
        ->and($violations[0]->fieldKeys)->toBe(['line_items', 'subtotal']);
});

it('flags totals that do not equal subtotal plus tax', function () {
    expect(violationMessages(consistentInvoice(['total' => 1190.0])))
        ->toBe(['Subtotal 1,000.00 + tax 200.00 = 1,200.00, but the total is 1,190.00.']);
});

it('flags the line whose amount is not quantity times unit price', function () {
    $values = consistentInvoice();
    $values['line_items'][1]['unit_price'] = 140;

    $violations = app(BusinessRuleChecker::class)->check(invoiceRules(), $values);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->message)->toBe('Line 2: 1 × 140.00 = 140.00, but the amount is 150.00.')
        ->and($violations[0]->rowIndexes)->toBe([1]);
});

it('tolerates rounding differences of up to one cent', function () {
    expect(violationMessages(consistentInvoice(['subtotal' => 1000.01, 'total' => 1200.01])))->toBe([]);
});

it('accepts formatted numeric strings from manual edits', function () {
    expect(violationMessages(consistentInvoice(['subtotal' => '1,000.00', 'tax' => '200', 'total' => '1,200.00'])))->toBe([]);
});

it('skips rules whose inputs are missing', function () {
    expect(violationMessages(['line_items' => null, 'subtotal' => null, 'tax' => 20.0, 'total' => 100.0]))->toBe([]);
});

it('ignores rules this version does not know', function () {
    $documentType = new DocumentType(['business_rules' => [['rule' => 'retired_rule', 'fields' => []]]]);

    expect(app(BusinessRuleChecker::class)->check($documentType, ['total' => 1]))->toBe([]);
});
