<?php

namespace App\Services\AI\Exceptions;

use Throwable;

/**
 * The provider answered, but the answer is unusable (refusal, truncation or
 * output that is not valid JSON).
 */
class AiResponseException extends AiException
{
    public static function refused(string $provider, ?string $category): self
    {
        return new self(
            "{$provider} declined the request".($category ? " ({$category})." : '.'),
            'The AI declined to process this content.',
        );
    }

    public static function truncated(string $provider): self
    {
        return new self(
            "{$provider} stopped at the max_tokens limit before finishing.",
            'The AI response was cut short. Please try again.',
        );
    }

    public static function invalidJson(string $provider, string $output, ?Throwable $previous = null): self
    {
        return new self(
            "{$provider} returned output that is not valid JSON: ".mb_substr($output, 0, 500),
            'The AI returned an unreadable answer. Please try again.',
            $previous,
        );
    }
}
