<?php

use App\Enums\AiFeature;
use App\Services\AI\Data\AiAttachment;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\EmbeddingRequest;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Drivers\OpenAiClient;
use App\Services\AI\Exceptions\AiResponseException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
});

function openAiDriver(string $model = 'gpt-test-model'): OpenAiClient
{
    return new OpenAiClient($model, [
        'api_key' => 'test-openai-key',
        'base_url' => 'https://api.openai.test/v1',
        'organization' => null,
    ], maxRetries: 2);
}

function openAiCompletionBody(string $content, array $overrides = []): array
{
    return array_replace_recursive([
        'id' => 'chatcmpl-test',
        'model' => 'gpt-test-model',
        'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $content, 'refusal' => null], 'finish_reason' => 'stop']],
        'usage' => ['prompt_tokens' => 900, 'completion_tokens' => 60],
    ], $overrides);
}

it('sends files, images and a strict json schema to chat completions', function () {
    Http::fake(['api.openai.test/v1/chat/completions' => Http::response(openAiCompletionBody('{"total": 99.5}'))]);
    $schema = ['type' => 'object', 'properties' => ['total' => ['type' => 'number']], 'required' => ['total'], 'additionalProperties' => false];

    $response = openAiDriver()->structured(
        new AiRequest(AiFeature::Extraction, [AiMessage::user(
            AiAttachment::fromContents('%PDF', 'application/pdf', 'invoice.pdf'),
            AiAttachment::fromContents('jpg', 'image/jpeg', 'page.jpg'),
            'Extract the total.',
        )], system: 'You extract invoice data.', maxTokens: 3000),
        new StructuredOutput('invoice', $schema),
    );

    expect($response->json)->toBe(['total' => 99.5])
        ->and($response->inputTokens)->toBe(900)
        ->and($response->outputTokens)->toBe(60);
    Http::assertSent(fn (Request $sent) => $sent->hasHeader('Authorization', 'Bearer test-openai-key')
        && $sent['model'] === 'gpt-test-model'
        && $sent['max_completion_tokens'] === 3000
        && $sent['messages'][0] === ['role' => 'system', 'content' => 'You extract invoice data.']
        && $sent['messages'][1]['content'][0] === ['type' => 'file', 'file' => ['filename' => 'invoice.pdf', 'file_data' => 'data:application/pdf;base64,'.base64_encode('%PDF')]]
        && $sent['messages'][1]['content'][1] === ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,'.base64_encode('jpg')]]
        && $sent['messages'][1]['content'][2] === ['type' => 'text', 'text' => 'Extract the total.']
        && $sent['response_format'] === ['type' => 'json_schema', 'json_schema' => ['name' => 'invoice', 'schema' => $schema, 'strict' => true]]);
});

it('treats a refusal as an unusable response', function () {
    Http::fake(['*' => Http::response(openAiCompletionBody('', ['choices' => [['message' => ['refusal' => 'I cannot help with that.']]]]))]);

    expect(fn () => openAiDriver()->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')])))
        ->toThrow(AiResponseException::class, 'OpenAI declined the request.');
});

it('rejects structured output cut off by the token limit', function () {
    Http::fake(['*' => Http::response(openAiCompletionBody('{"tot', ['choices' => [['finish_reason' => 'length']]]))]);

    expect(fn () => openAiDriver()->structured(
        new AiRequest(AiFeature::Extraction, [AiMessage::user('x')]),
        new StructuredOutput('invoice', ['type' => 'object', 'properties' => [], 'required' => [], 'additionalProperties' => false]),
    ))->toThrow(AiResponseException::class, 'OpenAI stopped at the max_tokens limit before finishing.');
});

it('streams content deltas and reads usage from the final chunk', function () {
    $stream = collect([
        ['choices' => [['delta' => ['role' => 'assistant', 'content' => '']]]],
        ['choices' => [['delta' => ['content' => 'Hello']]]],
        ['choices' => [['delta' => ['content' => ' world'], 'finish_reason' => 'stop']]],
        ['choices' => [], 'usage' => ['prompt_tokens' => 11, 'completion_tokens' => 4]],
    ])->map(fn (array $chunk) => 'data: '.json_encode($chunk)."\n\n")->implode('')."data: [DONE]\n\n";
    Http::fake(['*' => Http::response($stream, 200, ['Content-Type' => 'text/event-stream'])]);
    $chunks = [];

    $response = openAiDriver()->streamChat(
        new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')]),
        function (string $text) use (&$chunks) {
            $chunks[] = $text;
        },
    );

    expect($chunks)->toBe(['Hello', ' world'])
        ->and($response->text)->toBe('Hello world')
        ->and($response->inputTokens)->toBe(11)
        ->and($response->outputTokens)->toBe(4);
    Http::assertSent(fn (Request $sent) => $sent['stream_options'] === ['include_usage' => true]);
});

it('returns embeddings in input order', function () {
    Http::fake(['api.openai.test/v1/embeddings' => Http::response([
        'data' => [
            ['index' => 1, 'embedding' => [0.3, 0.4]],
            ['index' => 0, 'embedding' => [0.1, 0.2]],
        ],
        'usage' => ['prompt_tokens' => 8],
    ])]);

    $response = openAiDriver('embedding-test-model')->embed(new EmbeddingRequest(['first', 'second']));

    expect($response->vectors)->toBe([[0.1, 0.2], [0.3, 0.4]])
        ->and($response->inputTokens)->toBe(8);
    Http::assertSent(fn (Request $sent) => $sent['model'] === 'embedding-test-model' && $sent['input'] === ['first', 'second']);
});
