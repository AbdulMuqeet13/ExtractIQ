<?php

namespace App\Services\AI;

use App\Enums\AiProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Estimates the USD cost of a call from config('ai.pricing') and the
 * AI_PRICE_* overrides.
 */
class AiPricing
{
    public function chatCost(AiProvider $provider, string $model, int $inputTokens, int $outputTokens): float
    {
        if ($provider === AiProvider::Fake) {
            return 0.0;
        }

        $rates = $this->chatRates($model);

        if ($rates === null) {
            $this->warnUnpriced($model);

            return 0.0;
        }

        return $this->toCost($inputTokens, $rates['input']) + $this->toCost($outputTokens, $rates['output']);
    }

    public function embeddingCost(AiProvider $provider, string $model, int $inputTokens): float
    {
        if ($provider === AiProvider::Fake) {
            return 0.0;
        }

        $rate = config('ai.price_overrides.embedding') ?? $this->tableRates($model)['input'] ?? null;

        if (! is_numeric($rate)) {
            $this->warnUnpriced($model);

            return 0.0;
        }

        return $this->toCost($inputTokens, (float) $rate);
    }

    /**
     * @return array{input: float, output: float}|null
     */
    private function chatRates(string $model): ?array
    {
        $overrides = config('ai.price_overrides');

        if (is_numeric($overrides['input'] ?? null) && is_numeric($overrides['output'] ?? null)) {
            return ['input' => (float) $overrides['input'], 'output' => (float) $overrides['output']];
        }

        return $this->tableRates($model);
    }

    /**
     * Exact match first, then the longest table key the model name starts
     * with, so dated variants such as "model-2026-01-01" still resolve.
     *
     * @return array{input: float, output: float}|null
     */
    private function tableRates(string $model): ?array
    {
        /** @var array<string, array{input: float, output: float}> $table */
        $table = config('ai.pricing', []);

        if (isset($table[$model])) {
            return $table[$model];
        }

        $prefix = collect(array_keys($table))
            ->filter(fn (string $key): bool => Str::startsWith($model, $key.'-'))
            ->sortByDesc(fn (string $key): int => strlen($key))
            ->first();

        return $prefix === null ? null : $table[$prefix];
    }

    private function toCost(int $tokens, float $ratePerMillion): float
    {
        return round($tokens * $ratePerMillion / 1_000_000, 6);
    }

    private function warnUnpriced(string $model): void
    {
        Log::warning("No price configured for AI model [{$model}]. Set AI_PRICE_INPUT_PER_MTOK and AI_PRICE_OUTPUT_PER_MTOK so cost tracking and the spend cap work.");
    }
}
