import { Head, Link, router, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { StatusBadge } from '@/components/documents/status-badge';
import {
    DocumentIcon,
    ExclamationIcon,
    PhotoIcon,
    UploadIcon,
} from '@/components/icons';
import { Alert } from '@/components/ui/alert';
import { ButtonLink } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import { formatBytes, formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/documents';
import type { DocumentStatus, DocumentSummary, Paginated } from '@/types';

type IndexProps = {
    documents: Paginated<DocumentSummary>;
    counts: Record<'all' | DocumentStatus, number>;
    documentTypes: { id: number; name: string }[];
    filters: {
        status: DocumentStatus | null;
        type: number | null;
        search: string;
        batch: string | null;
    };
};

const tabs: { status: DocumentStatus | null; label: string }[] = [
    { status: null, label: 'All' },
    { status: 'needs_review', label: 'Needs review' },
    { status: 'approved', label: 'Approved' },
    { status: 'rejected', label: 'Rejected' },
    { status: 'failed', label: 'Failed' },
];

export default function DocumentsIndex({
    documents,
    counts,
    documentTypes,
    filters,
}: IndexProps) {
    const [search, setSearch] = useState(filters.search);
    const inFlight = counts.queued + counts.processing;
    const { start, stop } = usePoll(
        3000,
        { only: ['documents', 'counts'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (inFlight > 0) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [inFlight, start, stop]);

    function applyFilters(changes: Partial<IndexProps['filters']>) {
        const next = { ...filters, search, ...changes };
        router.get(
            index.url(),
            Object.fromEntries(
                Object.entries(next).filter(
                    ([, value]) => value !== null && value !== '',
                ),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    useEffect(() => {
        if (search === filters.search) {
            return;
        }

        const timeout = window.setTimeout(() => applyFilters({ search }), 300);

        return () => window.clearTimeout(timeout);
        // Debounce only on search input changes.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <>
            <Head title="Documents" />

            <div className="-mt-4 mb-6 flex flex-wrap items-center justify-between gap-4">
                <nav className="flex flex-wrap gap-1 rounded-lg bg-white p-1 shadow-sm ring-1 ring-slate-200">
                    {tabs.map((tab) => {
                        const isActive = filters.status === tab.status;
                        const count = tab.status
                            ? counts[tab.status]
                            : counts.all;

                        return (
                            <button
                                key={tab.label}
                                type="button"
                                onClick={() =>
                                    applyFilters({ status: tab.status })
                                }
                                className={cn(
                                    'flex items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium transition-colors',
                                    isActive
                                        ? 'bg-primary-50 text-primary-800'
                                        : 'text-slate-600 hover:bg-slate-50',
                                )}
                            >
                                {tab.label}
                                <span
                                    className={cn(
                                        'rounded-full px-1.5 text-xs tabular-nums',
                                        isActive
                                            ? 'bg-primary-100'
                                            : 'bg-slate-100 text-slate-500',
                                    )}
                                >
                                    {count}
                                </span>
                            </button>
                        );
                    })}
                </nav>
                <ButtonLink href={create()}>
                    <UploadIcon className="size-4" />
                    Upload
                </ButtonLink>
            </div>

            {inFlight > 0 && (
                <Alert tone="info" className="mb-4">
                    Extracting {inFlight}{' '}
                    {inFlight === 1 ? 'document' : 'documents'}. This page
                    updates automatically.
                </Alert>
            )}

            {filters.batch && (
                <div className="mb-4 flex items-center justify-between rounded-lg bg-primary-50 px-4 py-2.5 text-sm text-primary-800">
                    Showing your latest upload.
                    <button
                        type="button"
                        onClick={() => applyFilters({ batch: null })}
                        className="font-medium underline"
                    >
                        Show all documents
                    </button>
                </div>
            )}

            <div className="mb-4 flex flex-wrap gap-3">
                <Input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Search by file name…"
                    className="max-w-xs"
                    aria-label="Search documents"
                />
                <Select
                    value={filters.type ?? ''}
                    onChange={(event) =>
                        applyFilters({
                            type: event.target.value
                                ? Number(event.target.value)
                                : null,
                        })
                    }
                    className="w-auto"
                    aria-label="Filter by document type"
                >
                    <option value="">All document types</option>
                    {documentTypes.map((type) => (
                        <option key={type.id} value={type.id}>
                            {type.name}
                        </option>
                    ))}
                </Select>
            </div>

            {documents.data.length === 0 ? (
                counts.all === 0 ? (
                    <EmptyState
                        className="bg-white"
                        icon={<UploadIcon className="size-6" />}
                        title="No documents yet"
                        description="Upload invoices, receipts or CVs and they will appear here, ready for review."
                        action={
                            <ButtonLink href={create()}>
                                Upload documents
                            </ButtonLink>
                        }
                    />
                ) : (
                    <EmptyState
                        className="bg-white"
                        title="No documents match these filters"
                        description="Try another status, type or search term."
                    />
                )
            ) : (
                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-200 text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                                <tr>
                                    <th className="px-4 py-3">Document</th>
                                    <th className="px-4 py-3">Type</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Checks</th>
                                    <th className="px-4 py-3 text-right">
                                        Uploaded
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {documents.data.map((document) => (
                                    <tr
                                        key={document.id}
                                        className="group hover:bg-slate-50"
                                    >
                                        <td className="max-w-xs px-4 py-3">
                                            <Link
                                                href={show(document.id)}
                                                className="flex items-center gap-3"
                                            >
                                                {document.is_pdf ? (
                                                    <DocumentIcon className="size-5 shrink-0 text-slate-400" />
                                                ) : (
                                                    <PhotoIcon className="size-5 shrink-0 text-slate-400" />
                                                )}
                                                <span className="min-w-0">
                                                    <span className="block truncate font-medium text-slate-900 group-hover:text-primary-800">
                                                        {document.original_name}
                                                    </span>
                                                    <span className="text-xs text-slate-500">
                                                        {formatBytes(
                                                            document.size_bytes,
                                                        )}
                                                        {document.page_count
                                                            ? ` · ${document.page_count} ${document.page_count === 1 ? 'page' : 'pages'}`
                                                            : ''}
                                                    </span>
                                                </span>
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-slate-600">
                                            {document.document_type?.name ?? (
                                                <span className="text-slate-400">
                                                    {document.is_in_flight
                                                        ? 'Detecting…'
                                                        : '—'}
                                                </span>
                                            )}
                                            {document.was_auto_detected && (
                                                <span className="ml-1.5 text-xs text-slate-400">
                                                    (auto)
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            <StatusBadge
                                                status={document.status}
                                                label={document.status_label}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            {document.status === 'failed' ? (
                                                <span
                                                    className="line-clamp-1 text-xs text-rose-600"
                                                    title={
                                                        document.error_message ??
                                                        ''
                                                    }
                                                >
                                                    {document.error_message}
                                                </span>
                                            ) : document.issues_count > 0 ? (
                                                <span className="inline-flex items-center gap-1 text-xs font-medium text-amber-700">
                                                    <ExclamationIcon className="size-4" />
                                                    {document.issues_count} to
                                                    check
                                                </span>
                                            ) : document.processed_at ? (
                                                <span className="text-xs text-emerald-700">
                                                    All passed
                                                </span>
                                            ) : null}
                                        </td>
                                        <td
                                            className="px-4 py-3 text-right whitespace-nowrap text-slate-500"
                                            title={document.created_at ?? ''}
                                        >
                                            {formatRelativeTime(
                                                document.created_at,
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {documents.meta.last_page > 1 && (
                        <div className="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm text-slate-500">
                            <span>
                                {documents.meta.from}–{documents.meta.to} of{' '}
                                {documents.meta.total}
                            </span>
                            <div className="flex gap-2">
                                {documents.links.prev && (
                                    <Link
                                        href={documents.links.prev}
                                        preserveScroll
                                        className="rounded-md px-3 py-1.5 ring-1 ring-slate-300 hover:bg-slate-50"
                                    >
                                        Previous
                                    </Link>
                                )}
                                {documents.links.next && (
                                    <Link
                                        href={documents.links.next}
                                        preserveScroll
                                        className="rounded-md px-3 py-1.5 ring-1 ring-slate-300 hover:bg-slate-50"
                                    >
                                        Next
                                    </Link>
                                )}
                            </div>
                        </div>
                    )}
                </Card>
            )}
        </>
    );
}

DocumentsIndex.layout = { title: 'Documents' };
