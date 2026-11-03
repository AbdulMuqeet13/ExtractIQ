import type { FormDataConvertible, RequestPayload } from '@inertiajs/core';
import { Head, Link, router, usePoll } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { DocumentPreview } from '@/components/documents/document-preview';
import { StatusBadge } from '@/components/documents/status-badge';
import {
    CheckCircleIcon,
    ChevronDownIcon,
    ChevronUpIcon,
    ExclamationIcon,
    SparklesIcon,
    TrashIcon,
    XCircleIcon,
} from '@/components/icons';
import { ReviewField } from '@/components/review/review-field';
import { ShortcutsHelp } from '@/components/review/shortcuts-help';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { InputError } from '@/components/ui/input-error';
import { Select } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useKeyboardShortcuts } from '@/hooks/use-keyboard-shortcuts';
import { checkRules } from '@/lib/business-rules';
import { formatRelativeTime } from '@/lib/format';
import {
    approve,
    destroy,
    reject,
    reopen,
    reprocess,
    show,
} from '@/routes/documents';
import { update as updateFields } from '@/routes/documents/fields';
import type { ConfiguredRule, DocumentSummary } from '@/types';

type ShowProps = {
    document: DocumentSummary;
    businessRules: ConfiguredRule[];
    requiredKeys: string[];
    reviewer: string | null;
    queue: {
        position: number | null;
        total: number;
        previous_id: number | null;
        next_id: number | null;
    };
    documentTypes: { id: number; name: string }[];
};

const rejectionReasons = [
    'Duplicate of another document',
    'Not a valid document',
    'Scan is unreadable',
    'Wrong document type',
];

export default function ReviewDocument({
    document,
    businessRules,
    requiredKeys,
    reviewer,
    queue,
    documentTypes,
}: ShowProps) {
    const fields = useMemo(() => document.fields ?? [], [document.fields]);
    const isReviewable = document.status === 'needs_review';
    const [values, setValues] = useState<Record<string, unknown>>(() =>
        Object.fromEntries(fields.map((field) => [field.key, field.value])),
    );
    const [dirty, setDirty] = useState<Set<string>>(new Set());
    const [activeIndex, setActiveIndex] = useState<number | null>(null);
    const [dialog, setDialog] = useState<
        null | 'approve' | 'reject' | 'reprocess' | 'delete' | 'help'
    >(null);
    const [rejectionReason, setRejectionReason] = useState('');
    const [reprocessTypeId, setReprocessTypeId] = useState(
        String(document.document_type?.id ?? ''),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [isSubmitting, setIsSubmitting] = useState(false);
    const fieldRefs = useRef<(HTMLDivElement | null)[]>([]);
    const { start, stop } = usePoll(
        2500,
        { only: ['document', 'queue'] },
        { autoStart: false },
    );

    // Reset local edits whenever a different document (or a fresh save) arrives.
    useEffect(() => {
        setValues(
            Object.fromEntries(fields.map((field) => [field.key, field.value])),
        );
        setDirty(new Set());
        setActiveIndex(null);
        setErrors({});
    }, [fields]);

    useEffect(() => {
        if (document.is_in_flight) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [document.is_in_flight, start, stop]);

    const ruleViolations = useMemo(
        () => checkRules(businessRules, values),
        [businessRules, values],
    );

    const serverFieldIssues = useMemo(() => {
        const issues: Record<string, string[]> = {};

        for (const issue of document.validation_issues) {
            if (issue.type === 'field') {
                for (const key of issue.fields) {
                    issues[key] = [...(issues[key] ?? []), issue.message];
                }
            }
        }

        return issues;
    }, [document.validation_issues]);

    /**
     * Server issues describe the saved value, so an edited field drops them
     * and is re-checked here; business rules always run live.
     */
    function issuesFor(key: string): string[] {
        const field = fields.find((candidate) => candidate.key === key);
        const fieldIssues = dirty.has(key)
            ? requiredKeys.includes(key) && isBlank(values[key]) && field
                ? [`${field.label} is required but was not found.`]
                : []
            : (serverFieldIssues[key] ?? []);

        return [
            ...fieldIssues,
            ...ruleViolations
                .filter((violation) => violation.fields.includes(key))
                .map((violation) => violation.message),
        ];
    }

    const allIssues = fields.flatMap((field) =>
        issuesFor(field.key).map((message) => ({ key: field.key, message })),
    );
    const uniqueIssues = allIssues.filter(
        (issue, index) =>
            allIssues.findIndex((other) => other.message === issue.message) ===
            index,
    );

    function change(key: string, value: unknown) {
        setValues((current) => ({ ...current, [key]: value }));
        setDirty((current) => new Set(current).add(key));
    }

    function revert(key: string) {
        const field = fields.find((candidate) => candidate.key === key);
        change(key, field?.ai_value ?? null);
    }

    function edits(): Record<string, FormDataConvertible> {
        return Object.fromEntries(
            [...dirty].map((key) => [key, values[key] as FormDataConvertible]),
        );
    }

    function focusField(index: number) {
        const bounded = Math.max(0, Math.min(fields.length - 1, index));
        setActiveIndex(bounded);
        const element = fieldRefs.current[bounded];
        element?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        element
            ?.querySelector<HTMLElement>('input, textarea')
            ?.focus({ preventScroll: true });
    }

    function focusFieldByKey(key: string) {
        focusField(fields.findIndex((field) => field.key === key));
    }

    function submit(url: string, data: RequestPayload, onDone?: () => void) {
        router.post(url, data, {
            preserveScroll: true,
            onStart: () => {
                setIsSubmitting(true);
                setErrors({});
            },
            onError: (formErrors) => {
                setErrors(formErrors);

                if (formErrors.issues) {
                    setDialog('approve');
                }
            },
            onSuccess: () => {
                setDialog(null);
                onDone?.();
            },
            onFinish: () => setIsSubmitting(false),
        });
    }

    function save(then?: () => void) {
        if (dirty.size === 0) {
            then?.();

            return;
        }

        router.put(
            updateFields.url(document.id),
            { fields: edits() },
            {
                preserveScroll: true,
                onStart: () => setIsSubmitting(true),
                onSuccess: () => then?.(),
                onFinish: () => setIsSubmitting(false),
            },
        );
    }

    function requestApproval() {
        if (!isReviewable || isSubmitting) {
            return;
        }

        if (uniqueIssues.length > 0) {
            setDialog('approve');

            return;
        }

        submit(approve.url(document.id), { fields: edits() });
    }

    function goTo(documentId: number | null) {
        if (documentId) {
            save(() => router.visit(show.url(documentId)));
        }
    }

    useKeyboardShortcuts(
        {
            a: requestApproval,
            'mod+enter': requestApproval,
            r: () => isReviewable && setDialog('reject'),
            j: () => focusField(activeIndex === null ? 0 : activeIndex + 1),
            k: () => focusField(activeIndex === null ? 0 : activeIndex - 1),
            n: () => goTo(queue.next_id),
            p: () => goTo(queue.previous_id),
            'mod+s': () => save(),
            'shift+?': () => setDialog('help'),
            '?': () => setDialog('help'),
            escape: () =>
                (window.document.activeElement as HTMLElement | null)?.blur(),
        },
        !document.is_in_flight,
    );

    return (
        <>
            <Head title={document.original_name} />

            <div className="-mt-4 mb-4 flex flex-wrap items-center gap-3">
                <StatusBadge
                    status={document.status}
                    label={document.status_label}
                />
                {document.document_type && (
                    <span className="text-sm text-slate-600">
                        {document.document_type.name}
                        {document.was_auto_detected && (
                            <span className="ml-1 text-slate-400">
                                · auto-detected
                            </span>
                        )}
                    </span>
                )}
                <div className="ml-auto flex items-center gap-2">
                    {queue.total > 0 && (
                        <div className="flex items-center gap-1 rounded-lg bg-white px-1 py-1 text-sm shadow-sm ring-1 ring-slate-200">
                            <button
                                type="button"
                                onClick={() => goTo(queue.previous_id)}
                                disabled={!queue.previous_id}
                                className="rounded p-1 text-slate-500 hover:bg-slate-100 disabled:opacity-30"
                                title="Previous (P)"
                            >
                                <ChevronUpIcon className="size-4 -rotate-90" />
                            </button>
                            <span className="px-1 text-xs text-slate-500 tabular-nums">
                                {queue.position
                                    ? `${queue.position} of ${queue.total}`
                                    : `${queue.total}`}{' '}
                                to review
                            </span>
                            <button
                                type="button"
                                onClick={() => goTo(queue.next_id)}
                                disabled={!queue.next_id}
                                className="rounded p-1 text-slate-500 hover:bg-slate-100 disabled:opacity-30"
                                title="Next (N)"
                            >
                                <ChevronDownIcon className="size-4 -rotate-90" />
                            </button>
                        </div>
                    )}
                    {!document.is_in_flight && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setDialog('reprocess')}
                        >
                            <SparklesIcon className="size-4" />
                            <span className="hidden sm:inline">
                                Process again
                            </span>
                        </Button>
                    )}
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => setDialog('delete')}
                        className="text-rose-600 hover:bg-rose-50"
                    >
                        <TrashIcon className="size-4" />
                        <span className="sr-only">Delete</span>
                    </Button>
                </div>
            </div>

            <div className="grid gap-6 pb-24 lg:grid-cols-2">
                <Card className="h-[60vh] overflow-hidden lg:sticky lg:top-6 lg:h-[calc(100vh-10rem)]">
                    <DocumentPreview document={document} />
                </Card>

                <div className="space-y-4">
                    {document.is_in_flight && (
                        <Card className="flex flex-col items-center gap-3 px-6 py-16 text-center">
                            <Spinner className="size-8 text-primary" />
                            <p className="text-sm font-medium text-slate-900">
                                {document.status === 'queued'
                                    ? 'Waiting in the queue…'
                                    : 'Reading the document…'}
                            </p>
                            <p className="max-w-sm text-sm text-slate-500">
                                The AI is extracting each field and checking the
                                totals. This page updates on its own.
                            </p>
                        </Card>
                    )}

                    {document.status === 'failed' && (
                        <Alert tone="error" title="Extraction failed">
                            {document.error_message}
                        </Alert>
                    )}

                    {(document.status === 'approved' ||
                        document.status === 'rejected') && (
                        <div
                            className={`flex flex-wrap items-center gap-3 rounded-xl px-4 py-3 text-sm ring-1 ${document.status === 'approved' ? 'bg-emerald-50 text-emerald-800 ring-emerald-200' : 'bg-rose-50 text-rose-800 ring-rose-200'}`}
                        >
                            {document.status === 'approved' ? (
                                <CheckCircleIcon className="size-5" />
                            ) : (
                                <XCircleIcon className="size-5" />
                            )}
                            <span className="flex-1">
                                {document.status === 'approved'
                                    ? 'Approved'
                                    : 'Rejected'}
                                {reviewer && ` by ${reviewer}`}{' '}
                                {formatRelativeTime(document.reviewed_at)}
                                {document.rejection_reason && (
                                    <span className="block text-xs">
                                        Reason: {document.rejection_reason}
                                    </span>
                                )}
                            </span>
                            <Button
                                size="sm"
                                variant="secondary"
                                onClick={() =>
                                    submit(reopen.url(document.id), {})
                                }
                            >
                                Reopen for review
                            </Button>
                        </div>
                    )}

                    {isReviewable && (
                        <div
                            className={`rounded-xl px-4 py-3 text-sm ring-1 ${uniqueIssues.length > 0 ? 'bg-amber-50 ring-amber-200' : 'bg-emerald-50 ring-emerald-200'}`}
                        >
                            {uniqueIssues.length === 0 ? (
                                <p className="flex items-center gap-2 font-medium text-emerald-800">
                                    <CheckCircleIcon className="size-5" />
                                    All checks pass. Review the highlighted
                                    values and approve.
                                </p>
                            ) : (
                                <>
                                    <p className="flex items-center gap-2 font-medium text-amber-900">
                                        <ExclamationIcon className="size-5" />
                                        {uniqueIssues.length}{' '}
                                        {uniqueIssues.length === 1
                                            ? 'check needs'
                                            : 'checks need'}{' '}
                                        attention
                                    </p>
                                    <ul className="mt-2 space-y-1 pl-7">
                                        {uniqueIssues.map((issue) => (
                                            <li key={issue.message}>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        focusFieldByKey(
                                                            issue.key,
                                                        )
                                                    }
                                                    className="text-left text-amber-900 underline decoration-amber-300 underline-offset-2 hover:decoration-amber-700"
                                                >
                                                    {issue.message}
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                </>
                            )}
                        </div>
                    )}

                    {!document.is_in_flight && fields.length > 0 && (
                        <Card className="divide-y divide-slate-100 overflow-hidden">
                            {fields.map((field, index) => (
                                <ReviewField
                                    key={field.id}
                                    ref={(element) => {
                                        fieldRefs.current[index] = element;
                                    }}
                                    field={field}
                                    value={values[field.key]}
                                    issues={issuesFor(field.key)}
                                    flaggedRows={ruleViolations
                                        .filter((violation) =>
                                            violation.fields.includes(
                                                field.key,
                                            ),
                                        )
                                        .flatMap((violation) => violation.rows)}
                                    isEditable={isReviewable}
                                    isActive={activeIndex === index}
                                    isEdited={
                                        dirty.has(field.key)
                                            ? JSON.stringify(
                                                  values[field.key],
                                              ) !==
                                              JSON.stringify(field.ai_value)
                                            : field.was_edited
                                    }
                                    onChange={(value) =>
                                        change(field.key, value)
                                    }
                                    onRevert={() => revert(field.key)}
                                    onFocus={() => setActiveIndex(index)}
                                />
                            ))}
                        </Card>
                    )}

                    {!document.is_in_flight && (
                        <p className="text-center text-xs text-slate-400">
                            Press{' '}
                            <kbd className="rounded bg-slate-100 px-1.5 font-mono">
                                ?
                            </kbd>{' '}
                            for keyboard shortcuts ·{' '}
                            <Link
                                href={`/documents?status=needs_review`}
                                className="underline"
                            >
                                Back to the queue
                            </Link>
                        </p>
                    )}
                </div>
            </div>

            {isReviewable && (
                <div className="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 backdrop-blur lg:left-64">
                    <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                        <span className="text-sm text-slate-500">
                            {dirty.size > 0
                                ? `${dirty.size} unsaved ${dirty.size === 1 ? 'edit' : 'edits'}`
                                : 'No edits yet'}
                        </span>
                        <div className="ml-auto flex items-center gap-2">
                            {dirty.size > 0 && (
                                <Button
                                    variant="ghost"
                                    onClick={() => save()}
                                    disabled={isSubmitting}
                                >
                                    Save
                                </Button>
                            )}
                            <Button
                                variant="secondary"
                                onClick={() => setDialog('reject')}
                                disabled={isSubmitting}
                            >
                                Reject{' '}
                                <kbd className="ml-1 hidden rounded bg-slate-100 px-1 font-mono text-[10px] text-slate-500 sm:inline">
                                    R
                                </kbd>
                            </Button>
                            <Button
                                onClick={requestApproval}
                                loading={isSubmitting}
                            >
                                <CheckCircleIcon className="size-4" />
                                Approve{queue.total > 1 ? ' & next' : ''}{' '}
                                <kbd className="ml-1 hidden rounded bg-white/20 px-1 font-mono text-[10px] sm:inline">
                                    A
                                </kbd>
                            </Button>
                        </div>
                    </div>
                </div>
            )}

            <ConfirmDialog
                open={dialog === 'approve'}
                title="Approve with unresolved checks?"
                description={
                    <>
                        <p>
                            {errors.issues ??
                                `${uniqueIssues.length} ${uniqueIssues.length === 1 ? 'check still fails' : 'checks still fail'}. Approving sends the data on as it is.`}
                        </p>
                        <ul className="mt-2 list-disc space-y-0.5 pl-4 text-xs">
                            {uniqueIssues.slice(0, 5).map((issue) => (
                                <li key={issue.message}>{issue.message}</li>
                            ))}
                        </ul>
                    </>
                }
                confirmLabel="Approve anyway"
                processing={isSubmitting}
                onConfirm={() =>
                    submit(approve.url(document.id), {
                        fields: edits(),
                        acknowledge_issues: true,
                    })
                }
                onCancel={() => setDialog(null)}
            />

            <ConfirmDialog
                open={dialog === 'reject'}
                title="Reject this document?"
                description="Rejected documents are kept for reference but never exported or sent to webhooks."
                confirmLabel="Reject"
                tone="danger"
                processing={isSubmitting}
                onConfirm={() =>
                    submit(
                        reject.url(document.id),
                        { reason: rejectionReason },
                        () => setRejectionReason(''),
                    )
                }
                onCancel={() => setDialog(null)}
            >
                <div className="mb-2 flex flex-wrap gap-1.5">
                    {rejectionReasons.map((reason) => (
                        <button
                            key={reason}
                            type="button"
                            onClick={() => setRejectionReason(reason)}
                            className="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700 hover:bg-slate-200"
                        >
                            {reason}
                        </button>
                    ))}
                </div>
                <Textarea
                    value={rejectionReason}
                    onChange={(event) => setRejectionReason(event.target.value)}
                    placeholder="Why is this document being rejected?"
                    maxLength={500}
                    aria-label="Rejection reason"
                    autoFocus
                />
                <InputError message={errors.reason} className="mt-1" />
            </ConfirmDialog>

            <ConfirmDialog
                open={dialog === 'reprocess'}
                title="Process this document again?"
                description="The AI reads the document again and replaces the current values, including any edits."
                confirmLabel="Process again"
                processing={isSubmitting}
                onConfirm={() =>
                    submit(reprocess.url(document.id), {
                        document_type_id: reprocessTypeId || null,
                    })
                }
                onCancel={() => setDialog(null)}
            >
                <label
                    className="block text-sm font-medium text-slate-700"
                    htmlFor="reprocess-type"
                >
                    Document type
                </label>
                <Select
                    id="reprocess-type"
                    className="mt-1.5"
                    value={reprocessTypeId}
                    onChange={(event) => setReprocessTypeId(event.target.value)}
                >
                    {!document.document_type && (
                        <option value="">Auto-detect</option>
                    )}
                    {documentTypes.map((type) => (
                        <option key={type.id} value={type.id}>
                            {type.name}
                        </option>
                    ))}
                </Select>
            </ConfirmDialog>

            <ConfirmDialog
                open={dialog === 'delete'}
                title="Delete this document?"
                description="The file and its extracted data are removed permanently."
                confirmLabel="Delete document"
                tone="danger"
                processing={isSubmitting}
                onConfirm={() =>
                    router.delete(destroy.url(document.id), {
                        onStart: () => setIsSubmitting(true),
                        onFinish: () => setIsSubmitting(false),
                    })
                }
                onCancel={() => setDialog(null)}
            />

            <ShortcutsHelp
                open={dialog === 'help'}
                onClose={() => setDialog(null)}
            />
        </>
    );
}

function isBlank(value: unknown): boolean {
    return (
        value === null ||
        value === undefined ||
        value === '' ||
        (Array.isArray(value) && value.length === 0)
    );
}

ReviewDocument.layout = (props: ShowProps) => ({
    title: props.document.original_name,
});
