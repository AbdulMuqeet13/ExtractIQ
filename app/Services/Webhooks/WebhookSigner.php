<?php

namespace App\Services\Webhooks;

/**
 * HMAC-SHA256 signatures over "{timestamp}.{body}", so receivers can verify
 * both the sender and that the request is fresh.
 */
class WebhookSigner
{
    public function sign(string $body, string $secret, int $timestamp): string
    {
        return 'sha256='.hash_hmac('sha256', "{$timestamp}.{$body}", $secret);
    }

    public function verify(string $body, string $secret, int $timestamp, string $signature): bool
    {
        return hash_equals($this->sign($body, $secret, $timestamp), $signature);
    }
}
