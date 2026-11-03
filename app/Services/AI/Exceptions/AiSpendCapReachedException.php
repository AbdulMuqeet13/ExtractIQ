<?php

namespace App\Services\AI\Exceptions;

class AiSpendCapReachedException extends AiException
{
    public static function forToday(float $capUsd): self
    {
        return new self(
            "Daily AI spend cap of \${$capUsd} reached.",
            "Today's AI demo budget has been used up. AI features will be back tomorrow. Everything else keeps working.",
        );
    }
}
