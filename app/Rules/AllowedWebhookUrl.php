<?php

namespace App\Rules;

use App\Services\Webhooks\WebhookUrlGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class AllowedWebhookUrl implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $problem = app(WebhookUrlGuard::class)->problemWith((string) $value);

        if ($problem !== null) {
            $fail($problem);
        }
    }
}
