import { Head, Link } from '@inertiajs/react';
import { BarChart } from '@/components/charts/bar-chart';
import { StatusBadge } from '@/components/documents/status-badge';
import {
    ChartIcon,
    CheckCircleIcon,
    ClockIcon,
    DocumentIcon,
    SparklesIcon,
    UploadIcon,
} from '@/components/icons';
import { ButtonLink } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import { StatTile, StatTileSkeleton } from '@/components/ui/stat-tile';
import { formatRelativeTime } from '@/lib/format';
import { create, index, show } from '@/routes/documents';
import type { DocumentSummary } from '@/types';

type Stats = {
    totals: {
        uploaded: number;
        processed: number;
        awaiting_review: number;
        approved: number;
        rejected: number;
        failed: number;
        in_flight: number;
    };
    minutes_saved: number;
    accuracy: number | null;
    fields_reviewed: number;
    fields_edited: number;
    by_type: {
        id: number;
        name: string;
        approved: number;
        accuracy: number | null;
        minutes_saved: number;
    }[];
    most_edited_fields: { label: string; edits: number }[];
    daily: { date: string; approved: number }[];
};

type DashboardProps = {
    stats?: Stats;
    recentDocuments: DocumentSummary[];
    aiSpend: { spent_today: number; cap: number | null } | null;
};

function formatHours(minutes: number): string {
    if (minutes < 60) {
        return `${minutes} min`;
    }

    return `${(minutes / 60).toFixed(minutes >= 600 ? 0 : 1)} h`;
}

function formatPercent(value: number | null): string {
    return value === null ? '—' : `${(value * 100).toFixed(1)}%`;
}

function shortDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
    });
}

export default function Dashboard({
    stats,
    recentDocuments,
    aiSpend,
}: DashboardProps) {
    if (stats && stats.totals.uploaded === 0) {
        return (
            <>
                <Head title="Dashboard" />
                <EmptyState
                    className="bg-white"
                    icon={<UploadIcon className="size-6" />}
                    title="No documents yet"
                    description="Upload invoices, receipts, CVs or purchase orders. Once reviewers approve them, time saved and accuracy show up here."
                    action={
                        <ButtonLink href={create()}>
                            Upload your first documents
                        </ButtonLink>
                    }
                />
            </>
        );
    }

    return (
        <>
            <Head title="Dashboard" />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {!stats ? (
                    Array.from({ length: 4 }, (_, position) => (
                        <StatTileSkeleton key={position} />
                    ))
                ) : (
                    <>
                        <StatTile
                            label="Documents processed"
                            value={stats.totals.processed.toLocaleString()}
                            detail={`${stats.totals.approved} approved · ${stats.totals.rejected} rejected${stats.totals.failed ? ` · ${stats.totals.failed} failed` : ''}`}
                            icon={DocumentIcon}
                        />
                        <StatTile
                            label="Awaiting review"
                            value={stats.totals.awaiting_review.toLocaleString()}
                            detail={
                                stats.totals.in_flight > 0
                                    ? `${stats.totals.in_flight} still being extracted`
                                    : 'Open the review queue'
                            }
                            icon={ClockIcon}
                            href={index.url({
                                query: { status: 'needs_review' },
                            })}
                        />
                        <StatTile
                            label="Time saved"
                            value={formatHours(stats.minutes_saved)}
                            detail="Estimated manual data entry avoided on approved documents"
                            icon={SparklesIcon}
                        />
                        <StatTile
                            label="Field accuracy"
                            value={formatPercent(stats.accuracy)}
                            detail={
                                stats.fields_reviewed > 0
                                    ? `${stats.fields_edited} of ${stats.fields_reviewed} fields corrected by reviewers`
                                    : 'Shown once documents are approved'
                            }
                            icon={CheckCircleIcon}
                        />
                    </>
                )}
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-3">
                <Card className="xl:col-span-2">
                    <CardHeader
                        title="Approved documents per day"
                        description="Last 14 days"
                    />
                    <div className="px-6 py-5">
                        {stats ? (
                            <BarChart
                                title="Approved documents per day, last 14 days"
                                data={stats.daily.map((day) => ({
                                    label: day.date,
                                    value: day.approved,
                                }))}
                                formatLabel={shortDate}
                            />
                        ) : (
                            <div className="h-44 animate-pulse rounded-lg bg-slate-100" />
                        )}
                    </div>
                </Card>

                <Card>
                    <CardHeader
                        title="Fields reviewers fix most"
                        description="Where the AI needs the most help"
                    />
                    <div className="px-6 py-4">
                        {!stats ? (
                            <div className="space-y-3">
                                {Array.from({ length: 4 }, (_, position) => (
                                    <div
                                        key={position}
                                        className="h-5 animate-pulse rounded bg-slate-100"
                                    />
                                ))}
                            </div>
                        ) : stats.most_edited_fields.length === 0 ? (
                            <p className="py-6 text-center text-sm text-slate-500">
                                No corrections yet.
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {stats.most_edited_fields.map((field) => (
                                    <li
                                        key={field.label}
                                        className="flex items-center gap-3 text-sm"
                                    >
                                        <span className="w-32 truncate text-slate-700">
                                            {field.label}
                                        </span>
                                        <span className="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                            <span
                                                className="block h-full rounded-full bg-primary"
                                                style={{
                                                    width: `${(field.edits / stats.most_edited_fields[0].edits) * 100}%`,
                                                }}
                                            />
                                        </span>
                                        <span className="w-8 text-right text-slate-500 tabular-nums">
                                            {field.edits}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </Card>
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-3">
                <Card className="xl:col-span-2">
                    <CardHeader title="By document type" />
                    {!stats ? (
                        <div className="h-32 animate-pulse" />
                    ) : stats.by_type.length === 0 ? (
                        <p className="px-6 py-8 text-center text-sm text-slate-500">
                            Approve a few documents to see results per type.
                        </p>
                    ) : (
                        <table className="min-w-full text-sm">
                            <thead className="text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                                <tr>
                                    <th className="px-6 py-2">Type</th>
                                    <th className="px-6 py-2 text-right">
                                        Approved
                                    </th>
                                    <th className="px-6 py-2 text-right">
                                        Accuracy
                                    </th>
                                    <th className="px-6 py-2 text-right">
                                        Time saved
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {stats.by_type.map((row) => (
                                    <tr key={row.id}>
                                        <td className="px-6 py-3 text-slate-900">
                                            {row.name}
                                        </td>
                                        <td className="px-6 py-3 text-right tabular-nums">
                                            {row.approved}
                                        </td>
                                        <td className="px-6 py-3 text-right tabular-nums">
                                            {formatPercent(row.accuracy)}
                                        </td>
                                        <td className="px-6 py-3 text-right tabular-nums">
                                            {formatHours(row.minutes_saved)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </Card>

                <Card>
                    <CardHeader
                        title="Recent documents"
                        action={
                            <Link
                                href={index()}
                                className="text-sm font-medium text-primary"
                            >
                                View all
                            </Link>
                        }
                    />
                    <ul className="divide-y divide-slate-100">
                        {recentDocuments.map((document) => (
                            <li key={document.id}>
                                <Link
                                    href={show(document.id)}
                                    className="flex items-center gap-3 px-6 py-3 hover:bg-slate-50"
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-sm font-medium text-slate-900">
                                            {document.original_name}
                                        </span>
                                        <span className="text-xs text-slate-500">
                                            {document.document_type?.name ??
                                                'Detecting…'}{' '}
                                            ·{' '}
                                            {formatRelativeTime(
                                                document.created_at,
                                            )}
                                        </span>
                                    </span>
                                    <StatusBadge
                                        status={document.status}
                                        label={document.status_label}
                                    />
                                </Link>
                            </li>
                        ))}
                    </ul>
                </Card>
            </div>

            {aiSpend && (
                <p className="mt-6 flex items-center gap-2 text-xs text-slate-500">
                    <ChartIcon className="size-4" />
                    AI spend today: ${aiSpend.spent_today.toFixed(4)}
                    {aiSpend.cap !== null &&
                        ` of $${aiSpend.cap.toFixed(2)} daily demo cap`}
                </p>
            )}
        </>
    );
}

Dashboard.layout = { title: 'Dashboard' };
