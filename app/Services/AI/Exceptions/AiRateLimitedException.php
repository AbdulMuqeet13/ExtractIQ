<?php

namespace App\Services\AI\Exceptions;

use App\Enums\AiCallStatus;

class AiRateLimitedException extends AiException
{
    public static function afterRetries(string $provider, int $attempts): self
    {
        return new self(
            "{$provider} kept returning 429 after {$attempts} attempts.",
            'The AI service is busy right now. Please try again in a minute.',
        );
    }

    public function callStatus(): AiCallStatus
    {
        return AiCallStatus::RateLimited;
    }

    public function isTransient(): bool
    {
        return true;
    }
}
