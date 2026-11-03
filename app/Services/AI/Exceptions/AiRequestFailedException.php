<?php

namespace App\Services\AI\Exceptions;

class AiRequestFailedException extends AiException
{
    public static function rejected(string $provider, int $status, string $body): self
    {
        return new self(
            "{$provider} rejected the request with HTTP {$status}: {$body}",
            'The AI service could not process this request.',
        );
    }
}
