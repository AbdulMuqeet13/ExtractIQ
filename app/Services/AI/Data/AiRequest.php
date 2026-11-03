<?php

namespace App\Services\AI\Data;

use App\Enums\AiFeature;

final readonly class AiRequest
{
    /**
     * @param  list<AiMessage>  $messages
     */
    public function __construct(
        public AiFeature $feature,
        public array $messages,
        public ?string $system = null,
        public int $maxTokens = 16000,
        public ?int $userId = null,
    ) {}
}
