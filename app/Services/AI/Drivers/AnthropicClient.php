<?php

namespace App\Services\AI\Drivers;

use App\Enums\AiProvider;
use App\Services\AI\Data\AiAttachment;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\AiResponse;
use App\Services\AI\Data\EmbeddingRequest;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Exceptions\AiNotConfiguredException;
use App\Services\AI\Exceptions\AiResponseException;
use App\Services\AI\Exceptions\AiUnavailableException;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Claude via the Messages API (POST /v1/messages).
 */
class AnthropicClient extends HttpDriver
{
    private const string REFUSAL_FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /**
     * @param  array{api_key?: string|null, base_url?: string|null, api_version?: string|null, effort?: string|null, refusal_fallback?: bool}  $config
     */
    public function __construct(
        string $model,
        private readonly array $config,
        int $maxRetries = 3,
        int $timeoutSeconds = 180,
        int $maxBackoffSeconds = 30,
    ) {
        parent::__construct($model, $maxRetries, $timeoutSeconds, $maxBackoffSeconds);
    }

    public function provider(): AiProvider
    {
        return AiProvider::Anthropic;
    }

    public function chat(AiRequest $request): AiResponse
    {
        return $this->parseMessage($this->post('/v1/messages', $this->payload($request)));
    }

    public function streamChat(AiRequest $request, Closure $onText): AiResponse
    {
        $response = $this->post('/v1/messages', [...$this->payload($request), 'stream' => true], stream: true);

        $text = '';
        $inputTokens = 0;
        $outputTokens = 0;
        $stopReason = null;

        foreach ($this->serverSentEvents($response) as $event) {
            $data = json_decode($event['data'], true);

            if (! is_array($data)) {
                continue;
            }

            switch ($data['type'] ?? null) {
                case 'message_start':
                    $inputTokens = $this->countInputTokens($data['message']['usage'] ?? []);
                    break;
                case 'content_block_delta':
                    if (($data['delta']['type'] ?? null) === 'text_delta') {
                        $text .= $data['delta']['text'];
                        $onText($data['delta']['text']);
                    }
                    break;
                case 'message_delta':
                    $stopReason = $data['delta']['stop_reason'] ?? $stopReason;
                    $outputTokens = (int) ($data['usage']['output_tokens'] ?? $outputTokens);
                    break;
                case 'error':
                    throw AiUnavailableException::serverError(
                        $this->provider()->label(),
                        200,
                        (string) json_encode($data['error'] ?? $data),
                    );
            }
        }

        if ($stopReason === 'refusal') {
            throw AiResponseException::refused($this->provider()->label(), null);
        }

        return new AiResponse($this->provider(), $this->model, $text, $inputTokens, $outputTokens, $stopReason);
    }

    public function structured(AiRequest $request, StructuredOutput $output): AiResponse
    {
        $payload = $this->payload($request);
        $payload['output_config'] = [
            ...($payload['output_config'] ?? []),
            'format' => ['type' => 'json_schema', 'schema' => $output->schema],
        ];

        $response = $this->parseMessage($this->post('/v1/messages', $payload));

        if ($response->stopReason === 'max_tokens') {
            throw AiResponseException::truncated($this->provider()->label());
        }

        return new AiResponse(
            $response->provider,
            $response->model,
            $response->text,
            $response->inputTokens,
            $response->outputTokens,
            $response->stopReason,
            $this->decodeJsonOutput($response->text),
        );
    }

    public function embed(EmbeddingRequest $request): EmbeddingResponse
    {
        throw AiNotConfiguredException::unsupported($this->provider()->label(), 'embeddings');
    }

    protected function client(): PendingRequest
    {
        $headers = [
            'x-api-key' => $this->requireSetting($this->config['api_key'] ?? null, 'ANTHROPIC_API_KEY'),
            'anthropic-version' => $this->config['api_version'] ?? '2026-10-21',
        ];

        if ($this->config['refusal_fallback'] ?? false) {
            $headers['anthropic-beta'] = self::REFUSAL_FALLBACK_BETA;
        }

        return Http::baseUrl($this->config['base_url'] ?? 'https://api.anthropic.com')
            ->withHeaders($headers)
            ->acceptJson()
            ->asJson();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(AiRequest $request): array
    {
        $payload = [
            'model' => $this->model,
            'max_tokens' => $request->maxTokens,
            'messages' => array_map($this->formatMessage(...), $request->messages),
        ];

        if ($request->system !== null) {
            $payload['system'] = $request->system;
        }

        if (filled($this->config['effort'] ?? null)) {
            $payload['output_config'] = ['effort' => $this->config['effort']];
        }

        if ($this->config['refusal_fallback'] ?? false) {
            $payload['fallbacks'] = 'default';
        }

        return $payload;
    }

    /**
     * @return array{role: string, content: list<array<string, mixed>>}
     */
    private function formatMessage(AiMessage $message): array
    {
        return [
            'role' => $message->role,
            'content' => array_map(
                fn (string|AiAttachment $part): array => is_string($part)
                    ? ['type' => 'text', 'text' => $part]
                    : [
                        'type' => $part->isPdf() ? 'document' : 'image',
                        'source' => [
                            'type' => 'base64',
                            'media_type' => $part->mimeType,
                            'data' => $part->base64Data,
                        ],
                    ],
                $message->parts,
            ),
        ];
    }

    private function parseMessage(Response $response): AiResponse
    {
        $stopReason = $response->json('stop_reason');

        if ($stopReason === 'refusal') {
            throw AiResponseException::refused($this->provider()->label(), $response->json('stop_details.category'));
        }

        $text = $response->collect('content')
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        return new AiResponse(
            $this->provider(),
            (string) ($response->json('model') ?? $this->model),
            $text,
            $this->countInputTokens($response->json('usage', [])),
            (int) $response->json('usage.output_tokens', 0),
            $stopReason,
        );
    }

    /**
     * Cached prompt tokens are reported separately; count them all so cost
     * estimates err on the safe side.
     *
     * @param  array<string, mixed>  $usage
     */
    private function countInputTokens(array $usage): int
    {
        return (int) ($usage['input_tokens'] ?? 0)
            + (int) ($usage['cache_creation_input_tokens'] ?? 0)
            + (int) ($usage['cache_read_input_tokens'] ?? 0);
    }
}
