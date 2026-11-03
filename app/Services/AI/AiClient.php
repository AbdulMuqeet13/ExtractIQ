<?php

namespace App\Services\AI;

use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\AiResponse;
use App\Services\AI\Data\EmbeddingRequest;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\StructuredOutput;
use App\Services\AI\Exceptions\AiException;
use Closure;

/**
 * The single entry point the application uses for AI work. The bound
 * implementation picks the configured provider, enforces the demo spend cap
 * and records every call in ai_usage_logs.
 */
interface AiClient
{
    /**
     * @throws AiException
     */
    public function chat(AiRequest $request): AiResponse;

    /**
     * Stream a chat completion, invoking $onText for every text delta.
     *
     * @param  Closure(string): void  $onText
     *
     * @throws AiException
     */
    public function streamChat(AiRequest $request, Closure $onText): AiResponse;

    /**
     * Ask for JSON that matches the given schema. The decoded result is on
     * AiResponse::$json.
     *
     * @throws AiException
     */
    public function structured(AiRequest $request, StructuredOutput $output): AiResponse;

    /**
     * @throws AiException
     */
    public function embed(EmbeddingRequest $request): EmbeddingResponse;
}
