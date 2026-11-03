<?php

namespace App\Services\Insights;

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Services\AI\SpendGuard;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Aggregates ai_usage_logs for the admin cost page.
 */
class AiUsageReport
{
    public function __construct(private SpendGuard $spendGuard) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $today = CarbonImmutable::today();
        $thirtyDaysAgo = $today->subDays(29);

        return [
            'periods' => [
                'today' => $this->totals($today),
                'last_7_days' => $this->totals($today->subDays(6)),
                'last_30_days' => $this->totals($thirtyDaysAgo),
            ],
            'by_feature' => $this->groupedSince($thirtyDaysAgo, 'feature')
                ->map(fn (array $row): array => [...$row, 'label' => AiFeature::tryFrom($row['key'])?->label() ?? $row['key']])
                ->all(),
            'by_model' => $this->groupedSince($thirtyDaysAgo, 'model')->map(fn (array $row): array => [...$row, 'label' => $row['key']])->all(),
            'daily_cost' => $this->dailyCost($today->subDays(13)),
            'spend_cap' => [
                'enforced' => $this->spendGuard->isEnforced(),
                'cap' => $this->spendGuard->dailyCap(),
                'spent_today' => round($this->spendGuard->spentToday(), 4),
            ],
            'provider' => config('ai.provider'),
            'model' => config('ai.model') ?: null,
        ];
    }

    /**
     * @return array{calls: int, failed: int, input_tokens: int, output_tokens: int, cost: float}
     */
    private function totals(CarbonImmutable $since): array
    {
        $row = AiUsageLog::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('count(*) as calls, sum(input_tokens) as input_tokens, sum(output_tokens) as output_tokens, sum(estimated_cost) as cost')
            ->selectRaw('sum(case when status != ? then 1 else 0 end) as failed', [AiCallStatus::Success->value])
            ->toBase()
            ->first();

        return [
            'calls' => (int) ($row->calls ?? 0),
            'failed' => (int) ($row->failed ?? 0),
            'input_tokens' => (int) ($row->input_tokens ?? 0),
            'output_tokens' => (int) ($row->output_tokens ?? 0),
            'cost' => round((float) ($row->cost ?? 0), 4),
        ];
    }

    /**
     * @param  'feature'|'model'  $column
     * @return Collection<int, array{key: string, calls: int, cost: float, tokens: int}>
     */
    private function groupedSince(CarbonImmutable $since, string $column): Collection
    {
        $grouping = match ($column) {
            'feature' => 'feature as grouping',
            'model' => 'model as grouping',
        };

        return AiUsageLog::query()
            ->where('created_at', '>=', $since)
            ->selectRaw($grouping)
            ->selectRaw('count(*) as calls, sum(estimated_cost) as cost, sum(input_tokens + output_tokens) as tokens')
            ->groupBy('grouping')
            ->orderByDesc('cost')
            ->orderBy('grouping')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'key' => (string) $row->grouping,
                'calls' => (int) $row->calls,
                'cost' => round((float) $row->cost, 4),
                'tokens' => (int) $row->tokens,
            ]);
    }

    /**
     * @return list<array{date: string, cost: float}>
     */
    private function dailyCost(CarbonImmutable $start): array
    {
        $costs = AiUsageLog::query()
            ->where('created_at', '>=', $start)
            ->selectRaw('date(created_at) as day, sum(estimated_cost) as cost')
            ->groupBy('day')
            ->toBase()
            ->pluck('cost', 'day');

        return array_values(collect(range(0, 13))
            ->map(fn (int $offset): array => [
                'date' => $start->addDays($offset)->toDateString(),
                'cost' => round((float) ($costs[$start->addDays($offset)->toDateString()] ?? 0), 4),
            ])
            ->all());
    }

    /**
     * Recent calls for the log table.
     *
     * @return LengthAwarePaginator<int, array{id: int, user: string|null, feature: string, provider: string, model: string, input_tokens: int, output_tokens: int, cost: float, duration_ms: int, status: string, status_label: string, error_message: string|null, created_at: string|null}>
     */
    public function recentCalls(?AiFeature $feature = null): LengthAwarePaginator
    {
        return AiUsageLog::query()
            ->with('user:id,name')
            ->when($feature, fn (Builder $query, AiFeature $feature) => $query->where('feature', $feature))
            ->latest()
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AiUsageLog $log): array => [
                'id' => $log->id,
                'user' => $log->user?->name,
                'feature' => $log->feature->label(),
                'provider' => $log->provider->label(),
                'model' => $log->model,
                'input_tokens' => $log->input_tokens,
                'output_tokens' => $log->output_tokens,
                'cost' => (float) $log->estimated_cost,
                'duration_ms' => $log->duration_ms,
                'status' => $log->status->value,
                'status_label' => $log->status->label(),
                'error_message' => $log->error_message,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);
    }
}
