<?php

namespace App\Services\AI\Exceptions;

class AiNotConfiguredException extends AiException
{
    public static function missing(string $setting): self
    {
        return new self(
            "AI is not configured: {$setting} is missing.",
            'AI features are not configured yet. Please contact your administrator.',
        );
    }

    public static function invalidCredentials(string $provider, int $status): self
    {
        return new self(
            "{$provider} rejected the API key (HTTP {$status}).",
            'AI features are not configured correctly. Please contact your administrator.',
        );
    }

    public static function unsupported(string $provider, string $capability): self
    {
        return new self(
            "{$provider} does not support {$capability}.",
            'This AI feature is not available with the current configuration.',
        );
    }
}
