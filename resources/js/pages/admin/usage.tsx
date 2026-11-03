import { Head, Link, router } from '@inertiajs/react';
import { BarChart } from '@/components/charts/bar-chart';
import { Alert } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Card, CardHeader } from '@/components/ui/card';
import { Select } from '@/components/ui/select';
import { StatTile } from '@/components/ui/stat-tile';
import { formatRelativeTime } from '@/lib/format';
import { usage } from '@/routes/admin';
import type { Paginated } from '@/types';

type Totals = {
    calls: number;
    failed: number;
    input_tokens: number;
    output_tokens: number;
    cost: number;
};
type Grouped = {
    key: string;
    label: string;
    calls: number;
    cost: number;
    tokens: number;
};

type UsageProps = {
    summary: {
        periods: { today: Totals; last_7_days: Totals; last_30_days: Totals };
        by_feature: Grouped[];
        by_model: Grouped[];
        daily_cost: { date: string; cost: number }[];
        spend_cap: { enforced: boolean; cap: number; spent_today: number };
        provider: string;
        model: string | null;
    };
    calls: Paginated<{
        id: number;
        user: string | null;
        feature: string;
        provider: string;
        model: string;
        input_tokens: number;
        output_tokens: number;
        cost: number;
        duration_ms: number;
        status: string;
        status_label: string;
        error_message: string | null;
        created_at: string | null;
    }>;
    features: { value: string; label: string }[];
    filters: { feature: string | null };
};

function dollars(value: number, digits = 4): string {
    return `$${value.toFixed(digits)}`;
}

function tokens(value: number): string {
    return value >= 1_000_000
        ? `${(value / 1_000_000).toFixed(1)}M`
        : value >= 1000
          ? `${(value / 1000).toFixed(1)}k`
          : String(value);
}

function GroupTable({ title, rows }: { title: string; rows: Grouped[] }) {
    return (
        <Card>
            <CardHeader title={title} description="Last 30 days" />
            {rows.length === 0 ? (
                <p className="px-6 py-6 text-center text-sm text-slate-500">
                    No AI calls yet.
                </p>
            ) : (
                <table className="min-w-full text-sm">
                    <tbody className="divide-y divide-slate-100">
                        {rows.map((row) => (
                            <tr key={row.key}>
                                <td className="px-6 py-2.5 text-slate-900">
                                    {row.label}
                                </td>
                                <td className="px-6 py-2.5 text-right text-slate-500 tabular-nums">
                                    {row.calls} calls
                                </td>
                                <td className="px-6 py-2.5 text-right text-slate-500 tabular-nums">
                                    {tokens(row.tokens)} tokens
                                </td>
                                <td className="px-6 py-2.5 text-right font-medium tabular-nums">
                                    {dollars(row.cost)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </Card>
    );
}

export default function AiUsage({
    summary,
    calls,
    features,
    filters,
}: UsageProps) {
    const { today, last_7_days: week, last_30_days: month } = summary.periods;
    const cap = summary.spend_cap;

    return (
        <>
            <Head title="AI usage" />

            <p className="-mt-4 mb-6 text-sm text-slate-500">
                Provider{' '}
                <span className="font-medium text-slate-700">
                    {summary.provider}
                </span>
                {summary.model && (
                    <>
                        {' '}
                        · model{' '}
                        <code className="text-slate-700">{summary.model}</code>
                    </>
                )}
                . Costs are estimates from token counts and the prices in
                config/ai.php.
            </p>

            {cap.enforced && cap.spent_today >= cap.cap && (
                <Alert
                    tone="warning"
                    className="mb-6"
                    title="Daily demo budget reached"
                >
                    AI features are paused until midnight. Raise
                    DEMO_DAILY_AI_SPEND_CAP to resume sooner.
                </Alert>
            )}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatTile
                    label="Spend today"
                    value={dollars(today.cost, 2)}
                    detail={
                        cap.enforced
                            ? `${Math.min(100, Math.round((cap.spent_today / cap.cap) * 100))}% of the ${dollars(cap.cap, 2)} daily cap`
                            : 'No daily cap (demo mode off)'
                    }
                />
                <StatTile
                    label="Last 7 days"
                    value={dollars(week.cost, 2)}
                    detail={`${week.calls} calls`}
                />
                <StatTile
                    label="Last 30 days"
                    value={dollars(month.cost, 2)}
                    detail={`${tokens(month.input_tokens)} in · ${tokens(month.output_tokens)} out`}
                />
                <StatTile
                    label="Failure rate (30 days)"
                    value={
                        month.calls === 0
                            ? '—'
                            : `${((month.failed / month.calls) * 100).toFixed(1)}%`
                    }
                    detail={`${month.failed} of ${month.calls} calls failed or were rate limited`}
                />
            </div>

            <Card className="mt-6">
                <CardHeader
                    title="Estimated spend per day"
                    description="Last 14 days, in US dollars"
                />
                <div className="px-6 py-5">
                    <BarChart
                        title="Estimated AI spend per day, last 14 days"
                        data={summary.daily_cost.map((day) => ({
                            label: day.date,
                            value: day.cost,
                        }))}
                        formatValue={(value) =>
                            dollars(value, value < 1 ? 3 : 2)
                        }
                        formatLabel={(iso) =>
                            new Date(`${iso}T00:00:00`).toLocaleDateString(
                                undefined,
                                { month: 'short', day: 'numeric' },
                            )
                        }
                    />
                </div>
            </Card>

            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                <GroupTable title="By feature" rows={summary.by_feature} />
                <GroupTable title="By model" rows={summary.by_model} />
            </div>

            <Card className="mt-6 overflow-hidden">
                <CardHeader
                    title="Recent calls"
                    action={
                        <Select
                            aria-label="Filter by feature"
                            value={filters.feature ?? ''}
                            onChange={(event) =>
                                router.get(
                                    usage.url(),
                                    event.target.value
                                        ? { feature: event.target.value }
                                        : {},
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                    },
                                )
                            }
                            className="w-auto"
                        >
                            <option value="">All features</option>
                            {features.map((feature) => (
                                <option
                                    key={feature.value}
                                    value={feature.value}
                                >
                                    {feature.label}
                                </option>
                            ))}
                        </Select>
                    }
                />
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th className="px-4 py-2">When</th>
                                <th className="px-4 py-2">Feature</th>
                                <th className="px-4 py-2">User</th>
                                <th className="px-4 py-2">Model</th>
                                <th className="px-4 py-2 text-right">
                                    Tokens in / out
                                </th>
                                <th className="px-4 py-2 text-right">Cost</th>
                                <th className="px-4 py-2 text-right">Time</th>
                                <th className="px-4 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {calls.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-4 py-8 text-center text-slate-500"
                                    >
                                        No AI calls recorded yet.
                                    </td>
                                </tr>
                            )}
                            {calls.data.map((call) => (
                                <tr
                                    key={call.id}
                                    title={call.error_message ?? ''}
                                >
                                    <td className="px-4 py-2 whitespace-nowrap text-slate-500">
                                        {formatRelativeTime(call.created_at)}
                                    </td>
                                    <td className="px-4 py-2">
                                        {call.feature}
                                    </td>
                                    <td className="px-4 py-2 text-slate-600">
                                        {call.user ?? '—'}
                                    </td>
                                    <td className="px-4 py-2">
                                        <code className="text-xs">
                                            {call.model}
                                        </code>
                                    </td>
                                    <td className="px-4 py-2 text-right tabular-nums">
                                        {call.input_tokens.toLocaleString()} /{' '}
                                        {call.output_tokens.toLocaleString()}
                                    </td>
                                    <td className="px-4 py-2 text-right tabular-nums">
                                        {dollars(call.cost)}
                                    </td>
                                    <td className="px-4 py-2 text-right text-slate-500 tabular-nums">
                                        {(call.duration_ms / 1000).toFixed(1)} s
                                    </td>
                                    <td className="px-4 py-2">
                                        <Badge
                                            tone={
                                                call.status === 'success'
                                                    ? 'success'
                                                    : call.status ===
                                                        'rate_limited'
                                                      ? 'warning'
                                                      : 'danger'
                                            }
                                        >
                                            {call.status_label}
                                        </Badge>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                {calls.meta.last_page > 1 && (
                    <div className="flex justify-end gap-2 border-t border-slate-200 px-4 py-3 text-sm">
                        {calls.links.prev && (
                            <Link
                                href={calls.links.prev}
                                preserveScroll
                                className="rounded-md px-3 py-1.5 ring-1 ring-slate-300"
                            >
                                Previous
                            </Link>
                        )}
                        {calls.links.next && (
                            <Link
                                href={calls.links.next}
                                preserveScroll
                                className="rounded-md px-3 py-1.5 ring-1 ring-slate-300"
                            >
                                Next
                            </Link>
                        )}
                    </div>
                )}
            </Card>
        </>
    );
}

AiUsage.layout = { title: 'AI usage & cost' };
