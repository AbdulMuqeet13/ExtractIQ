<?php

use App\Enums\AiFeature;
use App\Services\AI\Data\AiAttachment;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Drivers\AnthropicClient;
use App\Services\AI\Exceptions\AiNotConfiguredException;
use App\Services\AI\Exceptions\AiRateLimitedException;
use App\Services\AI\Exceptions\AiRequestFailedException;
use App\Services\AI\Exceptions\AiResponseException;
use App\Services\AI\Exceptions\AiUnavailableException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
});

function anthropicDriver(array $config = []): AnthropicClient
{
    return new AnthropicClient('claude-test-model', [
        'api_key' => 'test-anthropic-key',
        'base_url' => 'https://api.anthropic.test',
        'api_version' => '2026-10-21',
        'effort' => null,
        'refusal_fallback' => false,
        ...$config,
    ], maxRetries: 2);
}

function anthropicMessageBody(string $text, array $overrides = []): array
{
    return array_replace_recursive([
        'id' => 'msg_test',
        'type' => 'message',
        'role' => 'assistant',
        'model' => 'claude-test-model',
        'content' => [['type' => 'text', 'text' => $text]],
        'stop_reason' => 'end_turn',
        'usage' => ['input_tokens' => 1200, 'output_tokens' => 80],
    ], $overrides);
}

function invoiceSchema(): StructuredOutput
{
    return new StructuredOutput('invoice', [
        'type' => 'object',
        'properties' => ['total' => ['type' => 'number']],
        'required' => ['total'],
        'additionalProperties' => false,
    ]);
}

it('sends documents, the schema and the api version to the messages endpoint', function () {
    Http::fake(['api.anthropic.test/v1/messages' => Http::response(anthropicMessageBody('{"total": 1180.5}'))]);
    $request = new AiRequest(
        AiFeature::Extraction,
        [AiMessage::user(AiAttachment::fromContents('%PDF-1.7 test', 'application/pdf', 'invoice.pdf'), 'Extract the total.')],
        system: 'You extract invoice data.',
        maxTokens: 4000,
    );

    $response = anthropicDriver(['effort' => 'medium'])->structured($request, invoiceSchema());

    expect($response->json)->toBe(['total' => 1180.5])
        ->and($response->inputTokens)->toBe(1200)
        ->and($response->outputTokens)->toBe(80);
    Http::assertSent(fn (Request $sent) => $sent->hasHeader('x-api-key', 'test-anthropic-key')
        && $sent->hasHeader('anthropic-version', '2026-10-21')
        && $sent['model'] === 'claude-test-model'
        && $sent['max_tokens'] === 4000
        && $sent['system'] === 'You extract invoice data.'
        && $sent['messages'][0]['content'][0] === [
            'type' => 'document',
            'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode('%PDF-1.7 test')],
        ]
        && $sent['messages'][0]['content'][1] === ['type' => 'text', 'text' => 'Extract the total.']
        && $sent['output_config'] === [
            'effort' => 'medium',
            'format' => ['type' => 'json_schema', 'schema' => invoiceSchema()->schema],
        ]
        && ! isset($sent['temperature']));
});

it('sends images as image blocks', function () {
    Http::fake(['*' => Http::response(anthropicMessageBody('Looks like a receipt.'))]);

    anthropicDriver()->chat(new AiRequest(AiFeature::Chat, [
        AiMessage::user(AiAttachment::fromContents('png-bytes', 'image/png', 'receipt.png'), 'What is this?'),
    ]));

    Http::assertSent(fn (Request $sent) => $sent['messages'][0]['content'][0]['type'] === 'image'
        && $sent['messages'][0]['content'][0]['source']['media_type'] === 'image/png');
});

it('opts into the server-side refusal fallback when enabled', function () {
    Http::fake(['*' => Http::response(anthropicMessageBody('Hi'))]);

    anthropicDriver(['refusal_fallback' => true])->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')]));

    Http::assertSent(fn (Request $sent) => $sent->hasHeader('anthropic-beta', 'server-side-fallback-2026-07-01')
        && $sent['fallbacks'] === 'default');
});

it('counts cached prompt tokens as input tokens', function () {
    Http::fake(['*' => Http::response(anthropicMessageBody('Hi', [
        'usage' => ['input_tokens' => 100, 'cache_creation_input_tokens' => 20, 'cache_read_input_tokens' => 5, 'output_tokens' => 3],
    ]))]);

    $response = anthropicDriver()->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')]));

    expect($response->inputTokens)->toBe(125);
});

it('retries rate limits using the retry-after header and then succeeds', function () {
    Http::fake(['*' => Http::sequence()
        ->push(['type' => 'error'], 429, ['retry-after' => '2'])
        ->push(['type' => 'error'], 529)
        ->push(anthropicMessageBody('Hi'))]);

    $response = anthropicDriver()->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')]));

    expect($response->text)->toBe('Hi');
    Http::assertSentCount(3);
    Sleep::assertSleptTimes(2);
    Sleep::assertSlept(fn ($duration) => $duration->totalMilliseconds === 2000.0, times: 1);
});

it('gives up on rate limits after the configured retries', function () {
    Http::fake(['*' => Http::response(['type' => 'error'], 429)]);

    expect(fn () => anthropicDriver()->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')])))
        ->toThrow(fn (AiRateLimitedException $exception) => expect($exception->userMessage())
            ->toBe('The AI service is busy right now. Please try again in a minute.'));

    Http::assertSentCount(3);
});

it('does not retry a rejected request', function () {
    Http::fake(['*' => Http::response(['error' => ['message' => 'max_tokens too large']], 400)]);

    expect(fn () => anthropicDriver()->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')])))
        ->toThrow(AiRequestFailedException::class);

    Http::assertSentCount(1);
    Sleep::assertNeverSlept();
});

it('reports an invalid api key as a configuration problem', function () {
    Http::fake(['*' => Http::response(['error' => ['type' => 'authentication_error']], 401)]);

    expect(fn () => anthropicDriver()->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')])))
        ->toThrow(AiNotConfiguredException::class, 'Anthropic rejected the API key (HTTP 401).');
});

it('reports server errors as temporarily unavailable after retrying', function () {
    Http::fake(['*' => Http::response('upstream error', 500)]);

    expect(fn () => anthropicDriver()->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')])))
        ->toThrow(AiUnavailableException::class);

    Http::assertSentCount(3);
});

it('fails fast without an api key', function () {
    Http::fake();

    expect(fn () => anthropicDriver(['api_key' => null])->chat(new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')])))
        ->toThrow(AiNotConfiguredException::class, 'AI is not configured: ANTHROPIC_API_KEY is missing.');

    Http::assertNothingSent();
});

it('rejects refusals and truncated structured output', function (array $overrides, string $message) {
    Http::fake(['*' => Http::response(anthropicMessageBody('{"tot', $overrides))]);

    expect(fn () => anthropicDriver()->structured(new AiRequest(AiFeature::Extraction, [AiMessage::user('x')]), invoiceSchema()))
        ->toThrow(AiResponseException::class, $message);
})->with([
    'refusal' => [['stop_reason' => 'refusal', 'stop_details' => ['category' => 'cyber']], 'Anthropic declined the request (cyber).'],
    'max tokens' => [['stop_reason' => 'max_tokens'], 'Anthropic stopped at the max_tokens limit before finishing.'],
]);

it('rejects structured output that is not valid json', function () {
    Http::fake(['*' => Http::response(anthropicMessageBody('Sorry, I cannot read this file.'))]);

    expect(fn () => anthropicDriver()->structured(new AiRequest(AiFeature::Extraction, [AiMessage::user('x')]), invoiceSchema()))
        ->toThrow(fn (AiResponseException $exception) => expect($exception->userMessage())
            ->toBe('The AI returned an unreadable answer. Please try again.'));
});

it('streams text deltas and collects usage', function () {
    $events = collect([
        ['message_start', ['type' => 'message_start', 'message' => ['usage' => ['input_tokens' => 42, 'output_tokens' => 1]]]],
        ['content_block_start', ['type' => 'content_block_start', 'index' => 0, 'content_block' => ['type' => 'text', 'text' => '']]],
        ['content_block_delta', ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => 'Hello']]],
        ['content_block_delta', ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => ' there']]],
        ['message_delta', ['type' => 'message_delta', 'delta' => ['stop_reason' => 'end_turn'], 'usage' => ['output_tokens' => 7]]],
        ['message_stop', ['type' => 'message_stop']],
    ])->map(fn (array $event) => "event: {$event[0]}\ndata: ".json_encode($event[1])."\n\n")->implode('');
    Http::fake(['*' => Http::response($events, 200, ['Content-Type' => 'text/event-stream'])]);
    $chunks = [];

    $response = anthropicDriver()->streamChat(
        new AiRequest(AiFeature::Chat, [AiMessage::user('Hi')]),
        function (string $text) use (&$chunks) {
            $chunks[] = $text;
        },
    );

    expect($chunks)->toBe(['Hello', ' there'])
        ->and($response->text)->toBe('Hello there')
        ->and($response->inputTokens)->toBe(42)
        ->and($response->outputTokens)->toBe(7);
    Http::assertSent(fn (Request $sent) => $sent['stream'] === true);
});
