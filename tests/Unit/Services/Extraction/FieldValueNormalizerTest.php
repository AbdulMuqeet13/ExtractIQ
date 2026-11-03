<?php

use App\Enums\FieldDataType;
use App\Services\Extraction\FieldValueNormalizer;

it('normalises money written in different styles', function (mixed $input, float $expected) {
    expect((new FieldValueNormalizer)->normalize(FieldDataType::Currency, $input))
        ->toBe(['value' => $expected, 'issues' => []]);
})->with([
    'plain number' => [1180.5, 1180.5],
    'symbol and thousands separator' => ['$1,180.50', 1180.5],
    'european format' => ['1.180,50 €', 1180.5],
    'decimal comma' => ['42,90', 42.9],
    'accounting negative' => ['(25.00)', -25.0],
    'rounds to cents' => [10.005, 10.01],
]);

it('reports a value that is not a number', function () {
    expect((new FieldValueNormalizer)->normalize(FieldDataType::Number, 'see attached'))
        ->toBe(['value' => 'see attached', 'issues' => ['"see attached" is not a number.']]);
});

it('normalises dates to ISO format', function (string $input, string $expected) {
    expect((new FieldValueNormalizer)->normalize(FieldDataType::Date, $input)['value'])->toBe($expected);
})->with([
    'already iso' => ['2026-03-14', '2026-03-14'],
    'written month' => ['14 March 2026', '2026-03-14'],
    'abbreviated month' => ['Mar 14, 2026', '2026-03-14'],
]);

it('reports dates that do not exist', function () {
    expect((new FieldValueNormalizer)->normalize(FieldDataType::Date, '2026-02-30'))
        ->toBe(['value' => '2026-02-30', 'issues' => ['"2026-02-30" is not a valid date.']]);
});

it('lowercases emails and reports invalid ones', function () {
    $normalizer = new FieldValueNormalizer;

    expect($normalizer->normalize(FieldDataType::Email, ' Ada@Brightfield.TEST '))->toBe(['value' => 'ada@brightfield.test', 'issues' => []])
        ->and($normalizer->normalize(FieldDataType::Email, 'ada at brightfield')['issues'])->toBe(['"ada at brightfield" is not a valid email address.']);
});

it('cleans lists into unique trimmed strings', function () {
    expect((new FieldValueNormalizer)->normalize(FieldDataType::List, [' Laravel ', 'React', 'Laravel', '']))
        ->toBe(['value' => ['Laravel', 'React'], 'issues' => []]);
});

it('normalises table cells by column type and drops empty rows', function () {
    $columns = [
        ['key' => 'description', 'label' => 'Description', 'data_type' => 'text'],
        ['key' => 'amount', 'label' => 'Amount', 'data_type' => 'currency'],
    ];

    $result = (new FieldValueNormalizer)->normalize(FieldDataType::Table, [
        ['description' => ' Racking ', 'amount' => '$850.00'],
        ['description' => null, 'amount' => null],
        ['description' => 'Freight', 'amount' => 'TBC'],
    ], $columns);

    expect($result)->toBe([
        'value' => [
            ['description' => 'Racking', 'amount' => 850.0],
            ['description' => 'Freight', 'amount' => 'TBC'],
        ],
        'issues' => ['Row 3, Amount: "TBC" is not a number.'],
    ]);
});

it('treats blank values as missing', function (FieldDataType $type, mixed $value) {
    expect((new FieldValueNormalizer)->normalize($type, $value))->toBe(['value' => null, 'issues' => []]);
})->with([
    [FieldDataType::Text, '   '],
    [FieldDataType::Currency, ''],
    [FieldDataType::Table, []],
    [FieldDataType::List, null],
]);
