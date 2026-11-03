<?php

namespace App\Services\AI\Data;

use App\Enums\AiProvider;

final readonly class AiResponse
{
    /**
     * @param  array<string, mixed>|null  $json
     */
    public function __construct(
        public AiProvider $provider,
        public string $model,
        public string $text,
        public int $inputTokens,
        public int $outputTokens,
        public ?string $stopReason = null,
        public ?array $json = null,
    ) {}
}
