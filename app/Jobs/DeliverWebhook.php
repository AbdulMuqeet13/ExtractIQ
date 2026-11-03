<?php

namespace App\Jobs;

use App\Enums\WebhookDeliveryStatus;
use App\Models\WebhookDelivery;
use App\Services\Webhooks\WebhookSigner;
use App\Services\Webhooks\WebhookUrlGuard;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * POSTs a signed webhook, retrying after 1, 5 and 30 minutes.
 */
class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    /**
     * Delays between attempts, in seconds.
     */
    public const array RETRY_DELAYS = [60, 300, 1800];

    public int $tries = 4;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public WebhookDelivery $delivery) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping("webhook-{$this->delivery->id}"))->releaseAfter(10)->expireAfter(60)];
    }

    public function handle(WebhookSigner $signer, WebhookUrlGuard $guard): void
    {
        $delivery = $this->delivery;
        $secret = $delivery->documentType?->webhook_secret;

        if (blank($secret)) {
            $this->fail('The document type no longer has a webhook configured.');

            return;
        }

        if (($problem = $guard->problemWith($delivery->url)) !== null) {
            $this->fail("Blocked: {$problem}");

            return;
        }

        $body = (string) json_encode($delivery->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $timestamp = now()->getTimestamp();
        $startedAt = hrtime(true);
        $delivery->attempts++;

        try {
            $response = Http::timeout((int) config('extractiq.webhooks.timeout_seconds'))
                ->withoutRedirecting()
                ->withHeaders([
                    'User-Agent' => 'ExtractIQ-Webhooks/1.0',
                    'X-ExtractIQ-Event' => $delivery->event,
                    'X-ExtractIQ-Delivery' => (string) $delivery->id,
                    'X-ExtractIQ-Timestamp' => (string) $timestamp,
                    'X-ExtractIQ-Signature' => $signer->sign($body, (string) $secret, $timestamp),
                ])
                ->withBody($body, 'application/json')
                ->post($delivery->url);
        } catch (ConnectionException $exception) {
            $this->recordFailedAttempt(null, null, 'Could not connect: '.Str::limit($exception->getMessage(), 300), $startedAt);

            return;
        }

        if ($response->successful()) {
            $delivery->forceFill([
                'status' => WebhookDeliveryStatus::Succeeded,
                'response_status' => $response->status(),
                'response_body' => Str::limit($response->body(), 2000),
                'error_message' => null,
                'duration_ms' => $this->elapsed($startedAt),
                'next_retry_at' => null,
                'delivered_at' => now(),
            ])->save();

            return;
        }

        $this->recordFailedAttempt($response->status(), $response->body(), "Receiver responded with HTTP {$response->status()}.", $startedAt);
    }

    /**
     * Called when the job gives up or crashes.
     */
    public function failed(?Throwable $exception): void
    {
        $this->delivery->forceFill([
            'status' => WebhookDeliveryStatus::Failed,
            'error_message' => $this->delivery->error_message ?? Str::limit((string) $exception?->getMessage(), 500),
            'next_retry_at' => null,
        ])->save();
    }

    private function recordFailedAttempt(?int $status, ?string $body, string $error, int $startedAt): void
    {
        $delay = self::RETRY_DELAYS[$this->delivery->attempts - 1] ?? null;
        $hasRetriesLeft = $delay !== null;

        $this->delivery->forceFill([
            'status' => $hasRetriesLeft ? WebhookDeliveryStatus::Pending : WebhookDeliveryStatus::Failed,
            'response_status' => $status,
            'response_body' => $body === null ? null : Str::limit($body, 2000),
            'error_message' => $error,
            'duration_ms' => $this->elapsed($startedAt),
            'next_retry_at' => $hasRetriesLeft ? now()->addSeconds($delay) : null,
        ])->save();

        if ($hasRetriesLeft) {
            $this->release($delay);
        }
    }

    private function elapsed(int $startedAt): int
    {
        return (int) ((hrtime(true) - $startedAt) / 1_000_000);
    }
}
