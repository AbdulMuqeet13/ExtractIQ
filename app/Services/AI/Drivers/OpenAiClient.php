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
use App\Services\AI\Exceptions\AiResponseException;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * OpenAI via Chat Completions (POST /chat/completions) and Embeddings.
 */
class OpenAiClient extends HttpDriver
{
    /**
     * @param  array{api_key?: string|null, base_url?: string|null, organization?: string|null}  $config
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
        return AiProvider::OpenAi;
    }

    public function chat(AiRequest $request): AiResponse
    {
        return $this->complete($this->payload($request));
    }

    public function streamChat(AiRequest $request, Closure $onText): AiResponse
    {
        $response = $this->post('/chat/completions', [
            ...$this->payload($request),
            'stream' => true,
            'stream_options' => ['include_usage' => true],
        ], stream: true);

        $text = '';
        $inputTokens = 0;
        $outputTokens = 0;
        $finishReason = null;

        foreach ($this->serverSentEvents($response) as $event) {
            if ($event['data'] === '[DONE]') {
                break;
            }

            $chunk = json_decode($event['data'], true);

            if (! is_array($chunk)) {
                continue;
            }

            $delta = $chunk['choices'][0]['delta']['content'] ?? null;

            if (is_string($delta) && $delta !== '') {
                $text .= $delta;
                $onText($delta);
            }

            $finishReason = $chunk['choices'][0]['finish_reason'] ?? $finishReason;

            if (isset($chunk['usage'])) {
                $inputTokens = (int) ($chunk['usage']['prompt_tokens'] ?? 0);
                $outputTokens = (int) ($chunk['usage']['completion_tokens'] ?? 0);
            }
        }

        return new AiResponse($this->provider(), $this->model, $text, $inputTokens, $outputTokens, $finishReason);
    }

    public function structured(AiRequest $request, StructuredOutput $output): AiResponse
    {
        $response = $this->complete([
            ...$this->payload($request),
            'response_format' => [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => $output->name,
                    'schema' => $output->schema,
                    'strict' => true,
                ],
            ],
        ]);

        if ($response->stopReason === 'length') {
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
        $response = $this->post('/embeddings', [
            'model' => $this->model,
            'input' => $request->inputs,
        ]);

        /** @var list<list<float>> $vectors */
        $vectors = $response->collect('data')
            ->sortBy('index')
            ->pluck('embedding')
            ->values()
            ->all();

        return new EmbeddingResponse(
            $this->provider(),
            $this->model,
            $vectors,
            (int) $response->json('usage.prompt_tokens', 0),
        );
    }

    protected function client(): PendingRequest
    {
        $client = Http::baseUrl($this->config['base_url'] ?? 'https://api.openai.com/v1')
            ->withToken($this->requireSetting($this->config['api_key'] ?? null, 'OPENAI_API_KEY'))
            ->acceptJson()
            ->asJson();

        if (filled($this->config['organization'] ?? null)) {
            $client->withHeaders(['OpenAI-Organization' => $this->config['organization']]);
        }

        return $client;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function complete(array $payload): AiResponse
    {
        $response = $this->post('/chat/completions', $payload);

        $refusal = $response->json('choices.0.message.refusal');

        if (filled($refusal)) {
            throw AiResponseException::refused($this->provider()->label(), null);
        }

        return new AiResponse(
            $this->provider(),
            (string) ($response->json('model') ?? $this->model),
            (string) $response->json('choices.0.message.content', ''),
            (int) $response->json('usage.prompt_tokens', 0),
            (int) $response->json('usage.completion_tokens', 0),
            $response->json('choices.0.finish_reason'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(AiRequest $request): array
    {
        $messages = array_map($this->formatMessage(...), $request->messages);

        if ($request->system !== null) {
            array_unshift($messages, ['role' => 'system', 'content' => $request->system]);
        }

        return [
            'model' => $this->model,
            'max_completion_tokens' => $request->maxTokens,
            'messages' => $messages,
        ];
    }

    /**
     * @return array{role: string, content: string|list<array<string, mixed>>}
     */
    private function formatMessage(AiMessage $message): array
    {
        if ($message->role === 'assistant') {
            return ['role' => 'assistant', 'content' => implode("\n", array_filter($message->parts, 'is_string'))];
        }

        return [
            'role' => 'user',
            'content' => array_map(
                fn (string|AiAttachment $part): array => match (true) {
                    is_string($part) => ['type' => 'text', 'text' => $part],
                    $part->isPdf() => ['type' => 'file', 'file' => ['filename' => $part->filename, 'file_data' => $part->dataUri()]],
                    default => ['type' => 'image_url', 'image_url' => ['url' => $part->dataUri()]],
                },
                $message->parts,
            ),
        ];
    }
}
