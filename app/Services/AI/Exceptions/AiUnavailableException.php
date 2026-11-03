<?php

namespace App\Services\AI\Exceptions;

use Throwable;

class AiUnavailableException extends AiException
{
    public static function serverError(string $provider, int $status, string $body): self
    {
        return new self(
            "{$provider} returned HTTP {$status}: {$body}",
            'The AI service is temporarily unavailable. Please try again shortly.',
        );
    }

    public static function connectionFailed(string $provider, Throwable $previous): self
    {
        return new self(
            "Could not reach {$provider}: {$previous->getMessage()}",
            'The AI service took too long to respond. Please try again shortly.',
            $previous,
        );
    }

    public function isTransient(): bool
    {
        return true;
    }
}
