<?php

use App\Actions\DocumentTypes\ProvisionBuiltinDocumentTypes;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\DocumentTypes\ExtractionSchemaBuilder;

/**
 * Walks a schema and returns a description of every node that breaks the
 * strict-mode rules both providers enforce.
 *
 * @return list<string>
 */
function strictSchemaProblems(array $node, string $path = '$'): array
{
    $problems = [];

    foreach (['minimum', 'maximum', 'minLength', 'maxLength', 'pattern', 'format', 'minItems', 'maxItems'] as $keyword) {
        if (array_key_exists($keyword, $node)) {
            $problems[] = "{$path} uses unsupported keyword {$keyword}";
        }
    }

    if (($node['type'] ?? null) === 'object') {
        if (($node['additionalProperties'] ?? null) !== false) {
            $problems[] = "{$path} is not closed with additionalProperties false";
        }

        if (($node['required'] ?? []) !== array_keys($node['properties'] ?? [])) {
            $problems[] = "{$path} does not require every property";
        }

        foreach ($node['properties'] ?? [] as $name => $property) {
            array_push($problems, ...strictSchemaProblems($property, "{$path}.{$name}"));
        }
    }

    if (isset($node['items'])) {
        array_push($problems, ...strictSchemaProblems($node['items'], "{$path}[]"));
    }

    foreach ($node['anyOf'] ?? [] as $position => $option) {
        array_push($problems, ...strictSchemaProblems($option, "{$path}|{$position}"));
    }

    return $problems;
}

function builtinType(string $key): DocumentType
{
    $user = User::factory()->create();
    app(ProvisionBuiltinDocumentTypes::class)->handle($user);

    return $user->documentTypes()->where('builtin_key', $key)->sole();
}

it('builds a strict schema for every built-in type', function (string $key) {
    $output = app(ExtractionSchemaBuilder::class)->build(builtinType($key));

    expect(strictSchemaProblems($output->schema))->toBe([])
        ->and($output->name)->toMatch('/^[a-zA-Z0-9_]+$/');
})->with(['invoice', 'receipt', 'cv']);

it('describes each field as a value with confidence and source snippet', function () {
    $schema = app(ExtractionSchemaBuilder::class)->build(builtinType('invoice'))->schema;

    $total = $schema['properties']['total'];
    expect($total['required'])->toBe(['value', 'confidence', 'source_snippet'])
        ->and($total['properties']['value'])->toBe(['anyOf' => [['type' => 'number'], ['type' => 'null']]])
        ->and($total['properties']['confidence']['enum'])->toBe(['high', 'medium', 'low'])
        ->and($total['description'])->toContain('The final amount due including tax.')
        ->and($total['description'])->toContain('This field is expected on every document.');
});

it('describes tables as rows of typed nullable columns', function () {
    $schema = app(ExtractionSchemaBuilder::class)->build(builtinType('invoice'))->schema;

    $rows = $schema['properties']['line_items']['properties']['value']['anyOf'][0];
    expect($rows['type'])->toBe('array')
        ->and(array_keys($rows['items']['properties']))->toBe(['description', 'quantity', 'unit_price', 'amount'])
        ->and($rows['items']['properties']['quantity']['anyOf'][0])->toBe(['type' => 'number'])
        ->and($rows['items']['properties']['description']['anyOf'][0])->toBe(['type' => 'string']);
});

it('describes lists as arrays of strings', function () {
    $schema = app(ExtractionSchemaBuilder::class)->build(builtinType('cv'))->schema;

    expect($schema['properties']['skills']['properties']['value']['anyOf'][0])
        ->toBe(['type' => 'array', 'items' => ['type' => 'string']]);
});
