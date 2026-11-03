<?php

namespace App\Services\AI;

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\AiResponse;
use App\Services\AI\Data\EmbeddingRequest;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Exceptions\AiException;
use Closure;
use Illuminate\Support\Str;
use Throwable;

/**
 * The application's AiClient: routes calls to the configured drivers,
 * enforces the spend cap and logs every call to ai_usage_logs.
 */
class AiGateway implements AiClient
{
    private ?AiDriver $chatDriver = null;

    private ?AiDriver $embeddingDriver = null;

    public function __construct(
        private readonly AiManager $manager,
        private readonly AiPricing $pricing,
        private readonly SpendGuard $spendGuard,
    ) {}

    public function chat(AiRequest $request): AiResponse
    {
        $driver = $this->chatDriver();

        return $this->track($request->feature, $request->userId, $driver, fn (): AiResponse => $driver->chat($request));
    }

    public function streamChat(AiRequest $request, Closure $onText): AiResponse
    {
        $driver = $this->chatDriver();

        return $this->track($request->feature, $request->userId, $driver, fn (): AiResponse => $driver->streamChat($request, $onText));
    }

    public function structured(AiRequest $request, StructuredOutput $output): AiResponse
    {
        $driver = $this->chatDriver();

        return $this->track($request->feature, $request->userId, $driver, fn (): AiResponse => $driver->structured($request, $output));
    }

    public function embed(EmbeddingRequest $request): EmbeddingResponse
    {
        $driver = $this->embeddingDriver ??= $this->manager->embeddingDriver();

        return $this->track($request->feature, $request->userId, $driver, fn (): EmbeddingResponse => $driver->embed($request));
    }

    private function chatDriver(): AiDriver
    {
        return $this->chatDriver ??= $this->manager->chatDriver();
    }

    /**
     * @template TResult of AiResponse|EmbeddingResponse
     *
     * @param  Closure(): TResult  $call
     * @return TResult
     */
    private function track(AiFeature $feature, ?int $userId, AiDriver $driver, Closure $call): AiResponse|EmbeddingResponse
    {
        $this->spendGuard->ensureBudgetAvailable();

        $startedAt = hrtime(true);

        try {
            $result = $call();
        } catch (Throwable $exception) {
            $this->record($feature, $userId, $driver, $startedAt, [
                'model' => $driver->model(),
                'status' => $exception instanceof AiException ? $exception->callStatus() : AiCallStatus::Failed,
                'error_message' => Str::limit($exception->getMessage(), 1000),
            ]);

            throw $exception;
        }

        $this->record($feature, $userId, $driver, $startedAt, $result instanceof AiResponse
            ? [
                'model' => $result->model,
                'input_tokens' => $result->inputTokens,
                'output_tokens' => $result->outputTokens,
                'estimated_cost' => $this->pricing->chatCost($result->provider, $result->model, $result->inputTokens, $result->outputTokens),
                'status' => AiCallStatus::Success,
            ]
            : [
                'model' => $result->model,
                'input_tokens' => $result->inputTokens,
                'estimated_cost' => $this->pricing->embeddingCost($result->provider, $result->model, $result->inputTokens),
                'status' => AiCallStatus::Success,
            ]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function record(AiFeature $feature, ?int $userId, AiDriver $driver, int $startedAt, array $attributes): void
    {
        AiUsageLog::query()->create([
            'user_id' => $userId,
            'feature' => $feature,
            'provider' => $driver->provider(),
            'duration_ms' => (int) ((hrtime(true) - $startedAt) / 1_000_000),
            ...$attributes,
        ]);
    }
}
