<?php

namespace App\Services\AI;

use App\Enums\AiProvider;
use App\Services\AI\Drivers\AnthropicClient;
use App\Services\AI\Drivers\FakeAiClient;
use App\Services\AI\Drivers\OpenAiClient;
use App\Services\AI\Exceptions\AiNotConfiguredException;
use Illuminate\Contracts\Container\Container;

/**
 * Builds provider drivers from config/ai.php.
 */
class AiManager
{
    public function __construct(private Container $container) {}

    public function chatDriver(): AiDriver
    {
        return $this->make(
            $this->provider(config('ai.provider'), 'AI_PROVIDER'),
            config('ai.model'),
            'AI_MODEL',
        );
    }

    public function embeddingDriver(): AiDriver
    {
        $provider = $this->provider(config('ai.embedding_provider'), 'AI_EMBEDDING_PROVIDER');

        if ($provider === AiProvider::Anthropic) {
            throw AiNotConfiguredException::unsupported($provider->label(), 'embeddings');
        }

        return $this->make($provider, config('ai.embedding_model'), 'AI_EMBEDDING_MODEL');
    }

    public function make(AiProvider $provider, ?string $model, string $modelSetting = 'AI_MODEL'): AiDriver
    {
        if ($provider === AiProvider::Fake) {
            return $this->container->make(FakeAiClient::class);
        }

        if (blank($model)) {
            throw AiNotConfiguredException::missing($modelSetting);
        }

        $reliability = [
            'maxRetries' => (int) config('ai.max_retries'),
            'timeoutSeconds' => (int) config('ai.timeout_seconds'),
            'maxBackoffSeconds' => (int) config('ai.max_backoff_seconds'),
        ];

        return match ($provider) {
            AiProvider::Anthropic => new AnthropicClient($model, config('ai.providers.anthropic'), ...$reliability),
            AiProvider::OpenAi => new OpenAiClient($model, config('ai.providers.openai'), ...$reliability),
        };
    }

    private function provider(mixed $value, string $setting): AiProvider
    {
        return AiProvider::tryFrom((string) $value)
            ?? throw AiNotConfiguredException::missing("a valid {$setting} (anthropic, openai or fake)");
    }
}
