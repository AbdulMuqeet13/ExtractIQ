<?php

namespace App\Services\AI\Exceptions;

use App\Enums\AiCallStatus;
use RuntimeException;
use Throwable;

/**
 * Base class for AI failures. The message is technical and goes to the logs;
 * userMessage() is safe to show in the UI.
 */
abstract class AiException extends RuntimeException
{
    public function __construct(string $message, private readonly string $userMessage, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public function userMessage(): string
    {
        return $this->userMessage;
    }

    public function callStatus(): AiCallStatus
    {
        return AiCallStatus::Failed;
    }

    /**
     * Whether trying the same request again later could succeed.
     */
    public function isTransient(): bool
    {
        return false;
    }
}
