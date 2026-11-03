<?php

namespace App\Enums;

enum AiCallStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case RateLimited = 'rate_limited';

    public function label(): string
    {
        return match ($this) {
            self::Success => 'Success',
            self::Failed => 'Failed',
            self::RateLimited => 'Rate limited',
        };
    }
}
