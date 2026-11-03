<?php

namespace App\Services\AI\Data;

use App\Enums\AiFeature;

final readonly class EmbeddingRequest
{
    /**
     * @param  list<string>  $inputs
     */
    public function __construct(
        public array $inputs,
        public AiFeature $feature = AiFeature::Embedding,
        public ?int $userId = null,
    ) {}
}
