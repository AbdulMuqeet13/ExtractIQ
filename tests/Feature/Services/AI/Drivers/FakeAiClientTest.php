<?php

use App\Enums\AiFeature;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\EmbeddingRequest;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Drivers\FakeAiClient;

it('generates structured output that follows the schema', function () {
    $schema = [
        'type' => 'object',
        'properties' => [
            'supplier' => ['type' => 'string'],
            'issued_on' => ['type' => 'string', 'format' => 'date'],
            'total' => ['type' => 'number'],
            'confidence' => ['type' => 'string', 'enum' => ['high', 'medium', 'low']],
            'notes' => ['anyOf' => [['type' => 'string'], ['type' => 'null']]],
            'line_items' => ['type' => 'array', 'items' => [
                'type' => 'object',
                'properties' => ['quantity' => ['type' => 'integer']],
                'required' => ['quantity'],
                'additionalProperties' => false,
            ]],
        ],
    ];

    $response = (new FakeAiClient)->structured(
        new AiRequest(AiFeature::Extraction, [AiMessage::user('Extract')]),
        new StructuredOutput('invoice', $schema),
    );

    expect($response->json)->toBe([
        'supplier' => 'Sample Supplier',
        'issued_on' => now()->toDateString(),
        'total' => 1.0,
        'confidence' => 'high',
        'notes' => 'Sample Notes',
        'line_items' => [['quantity' => 1]],
    ]);
});

it('uses a registered responder for structured output', function () {
    $client = (new FakeAiClient)->respondToStructuredUsing(fn () => ['document_type' => 'invoice']);

    $response = $client->structured(
        new AiRequest(AiFeature::Classification, [AiMessage::user('Classify')]),
        new StructuredOutput('classification', ['type' => 'object']),
    );

    expect($response->json)->toBe(['document_type' => 'invoice']);
});

it('streams the simulated reply word by word', function () {
    $chunks = [];

    $response = (new FakeAiClient)->streamChat(
        new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')]),
        function (string $text) use (&$chunks) {
            $chunks[] = $text;
        },
    );

    expect(implode('', $chunks))->toBe($response->text)
        ->and(count($chunks))->toBeGreaterThan(5);
});

it('returns the same normalised vector for the same text', function () {
    $client = new FakeAiClient;

    $first = $client->embed(new EmbeddingRequest(['Northwind invoice']))->vectors[0];
    $second = $client->embed(new EmbeddingRequest(['Northwind invoice']))->vectors[0];

    expect($first)->toBe($second)
        ->toHaveCount(8)
        ->and(round(sqrt(array_sum(array_map(fn (float $value) => $value ** 2, $first))), 3))->toBe(1.0);
});

it('names wrapped field values after their field', function () {
    $response = (new FakeAiClient)->structured(
        new AiRequest(AiFeature::Extraction, [AiMessage::user('Extract')]),
        new StructuredOutput('invoice', [
            'type' => 'object',
            'properties' => ['supplier_name' => ['type' => 'object', 'properties' => ['value' => ['type' => 'string']]]],
        ]),
    );

    expect($response->json)->toBe(['supplier_name' => ['value' => 'Sample Supplier Name']]);
});
