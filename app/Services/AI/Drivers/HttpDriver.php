<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\AiDriver;
use App\Services\AI\Exceptions\AiException;
use App\Services\AI\Exceptions\AiNotConfiguredException;
use App\Services\AI\Exceptions\AiRateLimitedException;
use App\Services\AI\Exceptions\AiRequestFailedException;
use App\Services\AI\Exceptions\AiResponseException;
use App\Services\AI\Exceptions\AiUnavailableException;
use Generator;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use JsonException;

abstract class HttpDriver implements AiDriver
{
    /**
     * Statuses worth retrying: timeouts, conflicts, rate limits and every 5xx
     * (including Anthropic's 529 "overloaded").
     */
    private const array RETRYABLE_STATUSES = [408, 409, 429];

    public function __construct(
        protected readonly string $model,
        protected readonly int $maxRetries = 3,
        protected readonly int $timeoutSeconds = 180,
        protected readonly int $maxBackoffSeconds = 30,
    ) {}

    public function model(): string
    {
        return $this->model;
    }

    /**
     * A pending request with authentication and base URL applied.
     */
    abstract protected function client(): PendingRequest;

    /**
     * POST to the provider, retrying transient failures with backoff.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws AiException
     */
    protected function post(string $path, array $payload, bool $stream = false): Response
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                $response = $this->client()
                    ->timeout($this->timeoutSeconds)
                    ->connectTimeout(10)
                    ->withOptions(['stream' => $stream])
                    ->post($path, $payload);
            } catch (ConnectionException $exception) {
                if ($attempt > $this->maxRetries) {
                    throw AiUnavailableException::connectionFailed($this->provider()->label(), $exception);
                }

                $this->pause($attempt);

                continue;
            }

            if ($response->successful()) {
                return $response;
            }

            if ($this->isRetryable($response->status()) && $attempt <= $this->maxRetries) {
                $this->pause($attempt, $response->header('retry-after'));

                continue;
            }

            throw $this->exceptionFor($response, $attempt);
        }
    }

    /**
     * Read a server-sent event stream one event at a time.
     *
     * @return Generator<int, array{event: string|null, data: string}>
     */
    protected function serverSentEvents(Response $response): Generator
    {
        $body = $response->toPsrResponse()->getBody();
        $event = null;

        while (! $body->eof()) {
            $line = rtrim(Utils::readLine($body), "\r\n");

            if (str_starts_with($line, 'event:')) {
                $event = trim(substr($line, 6));
            } elseif (str_starts_with($line, 'data:')) {
                yield ['event' => $event, 'data' => trim(substr($line, 5))];
                $event = null;
            }
        }
    }

    /**
     * @return array<string, mixed>
     *
     * @throws AiResponseException
     */
    protected function decodeJsonOutput(string $output): array
    {
        $trimmed = trim($output);

        // Some models wrap JSON in a markdown fence even when asked not to.
        if (str_starts_with($trimmed, '```')) {
            $trimmed = (string) preg_replace('/^```(?:json)?\s*|\s*```$/', '', $trimmed);
        }

        try {
            $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw AiResponseException::invalidJson($this->provider()->label(), $output, $exception);
        }

        if (! is_array($decoded) || array_is_list($decoded)) {
            throw AiResponseException::invalidJson($this->provider()->label(), $output);
        }

        return $decoded;
    }

    protected function exceptionFor(Response $response, int $attempts): AiException
    {
        $provider = $this->provider()->label();
        $status = $response->status();
        $body = Str::limit($response->body(), 500);

        return match (true) {
            in_array($status, [401, 403], true) => AiNotConfiguredException::invalidCredentials($provider, $status),
            $status === 429 => AiRateLimitedException::afterRetries($provider, $attempts),
            $status >= 500 || $status === 408 => AiUnavailableException::serverError($provider, $status, $body),
            default => AiRequestFailedException::rejected($provider, $status, $body),
        };
    }

    protected function requireSetting(?string $value, string $name): string
    {
        if (blank($value)) {
            throw AiNotConfiguredException::missing($name);
        }

        return $value;
    }

    private function isRetryable(int $status): bool
    {
        return $status >= 500 || in_array($status, self::RETRYABLE_STATUSES, true);
    }

    /**
     * Exponential backoff (1s, 2s, 4s...) with jitter, or the provider's
     * retry-after hint when it sends one.
     */
    private function pause(int $attempt, ?string $retryAfter = null): void
    {
        $milliseconds = is_numeric($retryAfter)
            ? (int) ((float) $retryAfter * 1000)
            : (2 ** ($attempt - 1)) * 1000 + random_int(0, 250);

        Sleep::for(min($milliseconds, $this->maxBackoffSeconds * 1000))->milliseconds();
    }
}
