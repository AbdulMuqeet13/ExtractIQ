<?php

namespace App\Services\AI;

use App\Models\AiUsageLog;
use App\Services\AI\Exceptions\AiSpendCapReachedException;

/**
 * Enforces the demo's daily global AI budget using ai_usage_logs.
 */
class SpendGuard
{
    public function isEnforced(): bool
    {
        return config('demo.enabled') && $this->dailyCap() > 0;
    }

    public function dailyCap(): float
    {
        return (float) config('demo.daily_ai_spend_cap_usd');
    }

    public function spentToday(): float
    {
        return (float) AiUsageLog::query()
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('estimated_cost');
    }

    public function isExhausted(): bool
    {
        return $this->isEnforced() && $this->spentToday() >= $this->dailyCap();
    }

    /**
     * @throws AiSpendCapReachedException
     */
    public function ensureBudgetAvailable(): void
    {
        if ($this->isExhausted()) {
            throw AiSpendCapReachedException::forToday($this->dailyCap());
        }
    }
}
