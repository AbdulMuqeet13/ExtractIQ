<?php

namespace App\Services\AI;

use App\Enums\AiProvider;

/**
 * A provider-specific implementation bound to a single model.
 */
interface AiDriver extends AiClient
{
    public function provider(): AiProvider;

    public function model(): string;
}
