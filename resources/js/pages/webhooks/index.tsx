import { Head, Link, router, usePoll } from '@inertiajs/react';
import { Fragment, useEffect, useState } from 'react';
import { ChevronDownIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import type { BadgeTone } from '@/components/ui/badge';
import { Button, ButtonLink } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import { formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as documentTypesIndex } from '@/routes/document-types';
import { show } from '@/routes/documents';
import { inbox, index, retry } from '@/routes/webhooks';
import type { Paginated } from '@/types';

type Delivery = {
    id: number;
    event: string;
    url: string;
    status: 'pending' | 'succeeded' | 'failed';
    status_label: string;
    attempts: number;
    response_status: number | null;
    response_body: string | null;
    error_message: string | null;
    duration_ms: number | null;
    payload: Record<string, unknown>;
    document_type: string | null;
    document: { id: number; name: string } | null;
    next_retry_at: string | null;
    delivered_at: string | null;
    created_at: string | null;
};

type WebhooksProps = {
    deliveries: Paginated<Delivery>;
    hasPending: boolean;
    filters: { status: string | null };
};

const tones: Record<Delivery['status'], BadgeTone> = {
    pending: 'info',
    succeeded: 'success',
    failed: 'danger',
};

export default function Webhooks({
    deliveries,
    hasPending,
    filters,
}: WebhooksProps) {
    const [expanded, setExpanded] = useState<number | null>(null);
    const { start, stop } = usePoll(
        3000,
        { only: ['deliveries', 'hasPending'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (hasPending) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [hasPending, start, stop]);

    return (
        <>
            <Head title="Webhooks" />

            <div className="-mt-4 mb-6 flex flex-wrap items-center justify-between gap-4">
                <nav className="flex gap-1 rounded-lg bg-white p-1 shadow-sm ring-1 ring-slate-200">
                    {[null, 'succeeded', 'pending', 'failed'].map((status) => (
                        <Link
                            key={status ?? 'all'}
                            href={index({ query: status ? { status } : {} })}
                            preserveScroll
                            className={cn(
                                'rounded-md px-3 py-1.5 text-sm font-medium',
                                filters.status === status
                                    ? 'bg-primary-50 text-primary-800'
                                    : 'text-slate-600 hover:bg-slate-50',
                            )}
                        >
                            {status === null
                                ? 'All'
                                : status === 'succeeded'
                                  ? 'Delivered'
                                  : status === 'pending'
                                    ? 'Pending'
                                    : 'Failed'}
                        </Link>
                    ))}
                </nav>
                <ButtonLink href={inbox()} variant="secondary">
                    Open test inbox
                </ButtonLink>
            </div>

            {deliveries.data.length === 0 ? (
                <EmptyState
                    className="bg-white"
                    title="No webhook deliveries yet"
                    description="Turn on a webhook for a document type. Every approval is then sent to your system as signed JSON, and each attempt shows up here."
                    action={
                        <ButtonLink href={documentTypesIndex()}>
                            Set up a webhook
                        </ButtonLink>
                    }
                />
            ) : (
                <Card className="overflow-hidden">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th className="px-4 py-3">Event</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="hidden px-4 py-3 md:table-cell">
                                    Response
                                </th>
                                <th className="px-4 py-3 text-right">Sent</th>
                                <th className="w-10" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 bg-white">
                            {deliveries.data.map((delivery) => (
                                <Fragment key={delivery.id}>
                                    <tr
                                        className="cursor-pointer hover:bg-slate-50"
                                        onClick={() =>
                                            setExpanded(
                                                expanded === delivery.id
                                                    ? null
                                                    : delivery.id,
                                            )
                                        }
                                    >
                                        <td className="px-4 py-3">
                                            <span className="block font-medium text-slate-900">
                                                {delivery.event}
                                            </span>
                                            <span className="block max-w-xs truncate text-xs text-slate-500">
                                                {delivery.document_type}
                                                {delivery.document &&
                                                    ` · ${delivery.document.name}`}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                tone={tones[delivery.status]}
                                            >
                                                {delivery.status_label}
                                            </Badge>
                                            <span className="ml-2 text-xs text-slate-400">
                                                {delivery.attempts}{' '}
                                                {delivery.attempts === 1
                                                    ? 'attempt'
                                                    : 'attempts'}
                                            </span>
                                        </td>
                                        <td className="hidden px-4 py-3 text-xs text-slate-500 md:table-cell">
                                            {delivery.response_status
                                                ? `HTTP ${delivery.response_status}`
                                                : delivery.error_message
                                                  ? 'No response'
                                                  : '—'}
                                            {delivery.duration_ms !== null &&
                                                ` · ${delivery.duration_ms} ms`}
                                            {delivery.status === 'pending' &&
                                                delivery.next_retry_at && (
                                                    <span className="block">
                                                        Retrying{' '}
                                                        {formatRelativeTime(
                                                            delivery.next_retry_at,
                                                        )}
                                                    </span>
                                                )}
                                        </td>
                                        <td className="px-4 py-3 text-right text-xs whitespace-nowrap text-slate-500">
                                            {formatRelativeTime(
                                                delivery.created_at,
                                            )}
                                        </td>
                                        <td className="px-2">
                                            <ChevronDownIcon
                                                className={cn(
                                                    'size-4 text-slate-400 transition',
                                                    expanded === delivery.id &&
                                                        'rotate-180',
                                                )}
                                            />
                                        </td>
                                    </tr>
                                    {expanded === delivery.id && (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="bg-slate-50 px-4 py-4"
                                            >
                                                <div className="mb-3 flex flex-wrap items-center gap-3 text-xs text-slate-600">
                                                    <code className="rounded bg-white px-2 py-1 ring-1 ring-slate-200">
                                                        POST {delivery.url}
                                                    </code>
                                                    {delivery.document && (
                                                        <Link
                                                            href={show(
                                                                delivery
                                                                    .document
                                                                    .id,
                                                            )}
                                                            className="font-medium text-primary"
                                                        >
                                                            Open document
                                                        </Link>
                                                    )}
                                                    {delivery.status ===
                                                        'failed' && (
                                                        <Button
                                                            size="sm"
                                                            onClick={() =>
                                                                router.post(
                                                                    retry.url(
                                                                        delivery.id,
                                                                    ),
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            Retry now
                                                        </Button>
                                                    )}
                                                </div>
                                                {delivery.error_message && (
                                                    <p className="mb-3 text-xs text-rose-700">
                                                        {delivery.error_message}
                                                    </p>
                                                )}
                                                <div className="grid gap-3 lg:grid-cols-2">
                                                    <div>
                                                        <p className="mb-1 text-xs font-semibold text-slate-500 uppercase">
                                                            Payload
                                                        </p>
                                                        <pre className="max-h-72 overflow-auto rounded-lg bg-slate-950 p-3 text-xs text-slate-200">
                                                            {JSON.stringify(
                                                                delivery.payload,
                                                                null,
                                                                2,
                                                            )}
                                                        </pre>
                                                    </div>
                                                    <div>
                                                        <p className="mb-1 text-xs font-semibold text-slate-500 uppercase">
                                                            Response body
                                                        </p>
                                                        <pre className="max-h-72 overflow-auto rounded-lg bg-white p-3 text-xs text-slate-700 ring-1 ring-slate-200">
                                                            {delivery.response_body ||
                                                                '(empty)'}
                                                        </pre>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    )}
                                </Fragment>
                            ))}
                        </tbody>
                    </table>
                    {deliveries.meta.last_page > 1 && (
                        <div className="flex justify-end gap-2 border-t border-slate-200 px-4 py-3 text-sm">
                            {deliveries.links.prev && (
                                <Link
                                    href={deliveries.links.prev}
                                    className="rounded-md px-3 py-1.5 ring-1 ring-slate-300"
                                >
                                    Previous
                                </Link>
                            )}
                            {deliveries.links.next && (
                                <Link
                                    href={deliveries.links.next}
                                    className="rounded-md px-3 py-1.5 ring-1 ring-slate-300"
                                >
                                    Next
                                </Link>
                            )}
                        </div>
                    )}
                </Card>
            )}
        </>
    );
}

Webhooks.layout = {
    title: 'Webhooks',
    description:
        'Every approved document sent to connected systems, with responses and retries.',
};
