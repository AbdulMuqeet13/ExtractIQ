<?php

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Enums\AiProvider;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\AI\AiClient;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\EmbeddingRequest;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Exceptions\AiNotConfiguredException;
use App\Services\AI\Exceptions\AiRateLimitedException;
use App\Services\AI\Exceptions\AiSpendCapReachedException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
    config([
        'ai.provider' => 'anthropic',
        'ai.model' => 'claude-opus-5-5',
        'ai.max_retries' => 1,
        'ai.providers.anthropic.api_key' => 'test-key',
        'ai.providers.anthropic.base_url' => 'https://api.anthropic.test',
        'ai.providers.anthropic.refusal_fallback' => false,
    ]);
});

function anthropicReply(int $inputTokens, int $outputTokens, string $model = 'claude-opus-5-5'): array
{
    return [
        'model' => $model,
        'content' => [['type' => 'text', 'text' => '{"total": 10}']],
        'stop_reason' => 'end_turn',
        'usage' => ['input_tokens' => $inputTokens, 'output_tokens' => $outputTokens],
    ];
}

function extractionRequest(?int $userId = null): AiRequest
{
    return new AiRequest(AiFeature::Extraction, [AiMessage::user('Extract')], userId: $userId);
}

function totalSchema(): StructuredOutput
{
    return new StructuredOutput('invoice', ['type' => 'object', 'properties' => ['total' => ['type' => 'number']], 'required' => ['total'], 'additionalProperties' => false]);
}

it('logs a successful call with tokens and estimated cost', function () {
    $user = User::factory()->create();
    Http::fake(['*' => Http::response(anthropicReply(1_000_000, 100_000))]);

    app(AiClient::class)->structured(extractionRequest($user->id), totalSchema());

    $log = AiUsageLog::query()->sole();
    expect($log)
        ->user_id->toBe($user->id)
        ->feature->toBe(AiFeature::Extraction)
        ->provider->toBe(AiProvider::Anthropic)
        ->model->toBe('claude-opus-5-5')
        ->input_tokens->toBe(1_000_000)
        ->output_tokens->toBe(100_000)
        ->estimated_cost->toBe('6.000000')
        ->status->toBe(AiCallStatus::Success);
});

it('prices calls with the configured overrides', function () {
    config(['ai.price_overrides.input' => '1.5', 'ai.price_overrides.output' => '3']);
    Http::fake(['*' => Http::response(anthropicReply(2_000_000, 1_000_000))]);

    app(AiClient::class)->structured(extractionRequest(), totalSchema());

    expect(AiUsageLog::query()->sole()->estimated_cost)->toBe('6.000000');
});

it('prices dated model variants from the base model entry', function () {
    Http::fake(['*' => Http::response(anthropicReply(1_000_000, 0, 'claude-opus-5-5-20261001'))]);

    app(AiClient::class)->structured(extractionRequest(), totalSchema());

    expect(AiUsageLog::query()->sole()->estimated_cost)->toBe('4.000000');
});

it('warns and records zero cost for a model without a price', function () {
    config(['ai.model' => 'claude-unpriced-model']);
    Log::spy();
    Http::fake(['*' => Http::response(anthropicReply(1000, 100, 'claude-unpriced-model'))]);

    app(AiClient::class)->structured(extractionRequest(), totalSchema());

    expect(AiUsageLog::query()->sole()->estimated_cost)->toBe('0.000000');
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'claude-unpriced-model'))->once();
});

it('logs a failed call and rethrows the error', function () {
    Http::fake(['*' => Http::response(['type' => 'error'], 429)]);

    expect(fn () => app(AiClient::class)->structured(extractionRequest(), totalSchema()))
        ->toThrow(AiRateLimitedException::class);

    expect(AiUsageLog::query()->sole())
        ->status->toBe(AiCallStatus::RateLimited)
        ->estimated_cost->toBe('0.000000')
        ->error_message->toBe('Anthropic kept returning 429 after 2 attempts.');
});

it('blocks ai calls once the daily demo budget is spent', function () {
    config(['demo.enabled' => true, 'demo.daily_ai_spend_cap_usd' => 1.0]);
    AiUsageLog::factory()->create(['estimated_cost' => 1.25]);
    Http::fake();

    expect(fn () => app(AiClient::class)->structured(extractionRequest(), totalSchema()))
        ->toThrow(fn (AiSpendCapReachedException $exception) => expect($exception->userMessage())
            ->toBe("Today's AI demo budget has been used up. AI features will be back tomorrow. Everything else keeps working."));

    Http::assertNothingSent();
    expect(AiUsageLog::query()->count())->toBe(1);
});

it('only counts spend from today against the cap', function () {
    config(['demo.enabled' => true, 'demo.daily_ai_spend_cap_usd' => 1.0]);
    AiUsageLog::factory()->create(['estimated_cost' => 5, 'created_at' => now()->subDay()]);
    Http::fake(['*' => Http::response(anthropicReply(10, 10))]);

    app(AiClient::class)->structured(extractionRequest(), totalSchema());

    Http::assertSentCount(1);
});

it('does not enforce the cap outside demo mode', function () {
    config(['demo.enabled' => false, 'demo.daily_ai_spend_cap_usd' => 1.0]);
    AiUsageLog::factory()->create(['estimated_cost' => 5]);
    Http::fake(['*' => Http::response(anthropicReply(10, 10))]);

    app(AiClient::class)->structured(extractionRequest(), totalSchema());

    Http::assertSentCount(1);
});

it('routes embeddings to the embedding provider', function () {
    config(['ai.embedding_provider' => 'fake']);

    $response = app(AiClient::class)->embed(new EmbeddingRequest(['Northwind Ledger invoice']));

    expect($response->vectors)->toHaveCount(1);
    expect(AiUsageLog::query()->sole())
        ->feature->toBe(AiFeature::Embedding)
        ->provider->toBe(AiProvider::Fake)
        ->estimated_cost->toBe('0.000000');
});

it('refuses anthropic as an embedding provider', function () {
    config(['ai.embedding_provider' => 'anthropic']);

    expect(fn () => app(AiClient::class)->embed(new EmbeddingRequest(['text'])))
        ->toThrow(AiNotConfiguredException::class, 'Anthropic does not support embeddings.');
});

it('requires a model for real providers', function () {
    config(['ai.model' => null]);

    expect(fn () => app(AiClient::class)->chat(extractionRequest()))
        ->toThrow(AiNotConfiguredException::class, 'AI is not configured: AI_MODEL is missing.');
});
