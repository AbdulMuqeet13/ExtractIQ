<?php

namespace App\Services\AI\Data;

use App\Enums\AiProvider;

final readonly class EmbeddingResponse
{
    /**
     * @param  list<list<float>>  $vectors
     */
    public function __construct(
        public AiProvider $provider,
        public string $model,
        public array $vectors,
        public int $inputTokens,
    ) {}
}
