<?php

namespace App\Services\AI\Drivers;

use App\Enums\AiProvider;
use App\Services\AI\AiDriver;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\AiResponse;
use App\Services\AI\Data\EmbeddingRequest;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\StructuredOutput;
use Closure;
use Illuminate\Support\Str;

/**
 * Simulated provider so the demo runs without API keys or spend. Structured
 * output is generated from the schema, and a custom responder can be
 * registered to return realistic data for a given schema.
 */
class FakeAiClient implements AiDriver
{
    private const string REPLY = 'This is a simulated response from the demo AI provider. Connect Anthropic or OpenAI to get real answers.';

    /**
     * @var (Closure(AiRequest, StructuredOutput): array<string, mixed>)|null
     */
    private ?Closure $structuredResponder = null;

    public function __construct(private readonly string $model = 'fake-model') {}

    public function provider(): AiProvider
    {
        return AiProvider::Fake;
    }

    public function model(): string
    {
        return $this->model;
    }

    /**
     * @param  Closure(AiRequest, StructuredOutput): array<string, mixed>  $responder
     */
    public function respondToStructuredUsing(Closure $responder): self
    {
        $this->structuredResponder = $responder;

        return $this;
    }

    public function chat(AiRequest $request): AiResponse
    {
        return $this->response($request, self::REPLY);
    }

    public function streamChat(AiRequest $request, Closure $onText): AiResponse
    {
        foreach (preg_split('/(?<= )/', self::REPLY) ?: [] as $word) {
            $onText($word);
        }

        return $this->response($request, self::REPLY);
    }

    public function structured(AiRequest $request, StructuredOutput $output): AiResponse
    {
        $json = $this->structuredResponder !== null
            ? ($this->structuredResponder)($request, $output)
            : $this->sampleFor($output->schema);

        /** @var array<string, mixed> $json */
        return $this->response($request, (string) json_encode($json), $json);
    }

    public function embed(EmbeddingRequest $request): EmbeddingResponse
    {
        return new EmbeddingResponse(
            $this->provider(),
            $this->model,
            array_map($this->vectorFor(...), $request->inputs),
            (int) ceil(array_sum(array_map('mb_strlen', $request->inputs)) / 4),
        );
    }

    /**
     * @param  array<string, mixed>|null  $json
     */
    private function response(AiRequest $request, string $text, ?array $json = null): AiResponse
    {
        $promptLength = mb_strlen((string) $request->system)
            + array_sum(array_map(fn (AiMessage $message): int => $message->textLength(), $request->messages));

        return new AiResponse(
            $this->provider(),
            $this->model,
            $text,
            (int) ceil($promptLength / 4),
            (int) ceil(mb_strlen($text) / 4),
            'end_turn',
            $json,
        );
    }

    /**
     * Build a value that satisfies the given JSON Schema node.
     *
     * @param  array<string, mixed>  $schema
     */
    private function sampleFor(array $schema, string $key = 'value'): mixed
    {
        if (isset($schema['enum']) && is_array($schema['enum'])) {
            return $schema['enum'][0];
        }

        if (isset($schema['anyOf']) && is_array($schema['anyOf'])) {
            $nonNull = collect($schema['anyOf'])->first(fn (array $option): bool => ($option['type'] ?? null) !== 'null');

            return $this->sampleFor($nonNull ?? $schema['anyOf'][0], $key);
        }

        $type = $schema['type'] ?? 'string';

        if (is_array($type)) {
            $type = collect($type)->first(fn (string $candidate): bool => $candidate !== 'null') ?? 'null';
        }

        /** @var array<string, array<string, mixed>> $properties */
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];

        return match ($type) {
            'object' => $this->sampleObject($properties, $key),
            'array' => [$this->sampleFor($schema['items'] ?? ['type' => 'string'], Str::singular($key))],
            'integer' => 1,
            'number' => 1.0,
            'boolean' => true,
            'null' => null,
            default => match ($schema['format'] ?? null) {
                'date' => now()->toDateString(),
                'email' => 'sample@example.test',
                default => 'Sample '.Str::headline($key),
            },
        };
    }

    /**
     * Extraction schemas wrap each field as {value, confidence, ...}, so a
     * "value" property is named after its parent field instead.
     *
     * @param  array<string, array<string, mixed>>  $properties
     * @return array<string, mixed>
     */
    private function sampleObject(array $properties, string $parentKey): array
    {
        $sample = [];

        foreach ($properties as $name => $property) {
            $sample[$name] = $this->sampleFor($property, $name === 'value' ? $parentKey : $name);
        }

        return $sample;
    }

    /**
     * A deterministic, normalised 8-dimension vector derived from the text.
     *
     * @return list<float>
     */
    private function vectorFor(string $input): array
    {
        $values = array_map(
            fn (int $dimension): float => (float) (crc32($dimension.$input) % 1000) / 1000,
            range(0, 7),
        );
        $magnitude = sqrt(array_sum(array_map(fn (float $value): float => $value ** 2, $values))) ?: 1.0;

        return array_map(fn (float $value): float => round($value / $magnitude, 6), $values);
    }
}
