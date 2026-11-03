<?php

use App\Services\Extraction\SchemaValidator;

function totalFieldSchema(): array
{
    return [
        'type' => 'object',
        'properties' => [
            'total' => [
                'type' => 'object',
                'properties' => [
                    'value' => ['anyOf' => [['type' => 'number'], ['type' => 'null']]],
                    'confidence' => ['type' => 'string', 'enum' => ['high', 'medium', 'low']],
                ],
                'required' => ['value', 'confidence'],
                'additionalProperties' => false,
            ],
        ],
        'required' => ['total'],
        'additionalProperties' => false,
    ];
}

it('accepts data that matches the schema', function (mixed $value) {
    expect((new SchemaValidator)->validate(['total' => ['value' => $value, 'confidence' => 'high']], totalFieldSchema()))->toBe([]);
})->with([12.5, 12, null]);

it('describes every problem with its path', function () {
    $errors = (new SchemaValidator)->validate(
        ['total' => ['value' => '12.50', 'confidence' => 'certain', 'note' => 'x'], 'extra' => true],
        totalFieldSchema(),
    );

    expect($errors)->toBe([
        'root.total.value does not match any allowed type',
        'root.total.confidence must be one of: high, medium, low',
        'root.total.note is not an allowed property',
        'root.extra is not an allowed property',
    ]);
});

it('reports missing required properties', function () {
    expect((new SchemaValidator)->validate(['total' => ['value' => 1]], totalFieldSchema()))
        ->toBe(['root.total.confidence is missing']);
});

it('validates array items', function () {
    $schema = ['type' => 'array', 'items' => ['type' => 'string']];

    expect((new SchemaValidator)->validate(['a', 2], $schema))->toBe(['root[1] must be a string'])
        ->and((new SchemaValidator)->validate(['a' => 'b'], $schema))->toBe(['root must be an array']);
});
