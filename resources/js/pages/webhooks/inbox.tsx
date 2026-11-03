import { Head, router, usePoll } from '@inertiajs/react';
import { CheckCircleIcon, ExclamationIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardBody, CardHeader } from '@/components/ui/card';
import { CopyButton } from '@/components/ui/copy-button';
import { EmptyState } from '@/components/ui/empty-state';
import { formatRelativeTime } from '@/lib/format';
import { clear } from '@/routes/webhooks/inbox';

type InboxProps = {
    inboxUrl: string;
    requests: {
        id: number;
        headers: Record<string, string>;
        body: string;
        signature_valid: boolean | null;
        received_at: string | null;
    }[];
};

function prettyBody(body: string): string {
    try {
        return JSON.stringify(JSON.parse(body), null, 2);
    } catch {
        return body;
    }
}

export default function WebhookInbox({ inboxUrl, requests }: InboxProps) {
    usePoll(3000, { only: ['requests'] });

    return (
        <>
            <Head title="Test inbox" />

            <Card className="mb-6">
                <CardHeader
                    title="Your test inbox URL"
                    description="Paste this into a document type's webhook settings to watch deliveries arrive here, no receiver of your own needed."
                />
                <CardBody className="flex flex-wrap items-center gap-3">
                    <code className="min-w-0 flex-1 truncate rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700 ring-1 ring-slate-200">
                        {inboxUrl}
                    </code>
                    <CopyButton value={inboxUrl} />
                    {requests.length > 0 && (
                        <Button
                            size="sm"
                            variant="ghost"
                            onClick={() =>
                                router.delete(clear.url(), {
                                    preserveScroll: true,
                                })
                            }
                        >
                            Clear inbox
                        </Button>
                    )}
                </CardBody>
            </Card>

            {requests.length === 0 ? (
                <EmptyState
                    className="bg-white"
                    title="Waiting for the first request…"
                    description="Send a test from a document type's webhook settings, or approve a document of a type that uses this URL. This page refreshes on its own."
                />
            ) : (
                <div className="space-y-4">
                    {requests.map((request) => (
                        <Card key={request.id}>
                            <div className="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-3">
                                <Badge tone="primary">
                                    {request.headers['x-extractiq-event'] ??
                                        'request'}
                                </Badge>
                                {request.signature_valid === true && (
                                    <span className="flex items-center gap-1 text-xs font-medium text-emerald-700">
                                        <CheckCircleIcon className="size-4" />{' '}
                                        Signature valid
                                    </span>
                                )}
                                {request.signature_valid === false && (
                                    <span className="flex items-center gap-1 text-xs font-medium text-rose-700">
                                        <ExclamationIcon className="size-4" />{' '}
                                        Signature does not match
                                    </span>
                                )}
                                <span className="ml-auto text-xs text-slate-500">
                                    {formatRelativeTime(request.received_at)}
                                </span>
                            </div>
                            <div className="grid gap-4 p-5 lg:grid-cols-[16rem_minmax(0,1fr)]">
                                <dl className="space-y-2 text-xs">
                                    {Object.entries(request.headers).map(
                                        ([name, value]) => (
                                            <div key={name}>
                                                <dt className="font-medium text-slate-500">
                                                    {name}
                                                </dt>
                                                <dd className="break-all text-slate-700">
                                                    {value}
                                                </dd>
                                            </div>
                                        ),
                                    )}
                                </dl>
                                <pre className="max-h-96 overflow-auto rounded-lg bg-slate-950 p-4 text-xs text-slate-200">
                                    {prettyBody(request.body)}
                                </pre>
                            </div>
                        </Card>
                    ))}
                </div>
            )}
        </>
    );
}

WebhookInbox.layout = {
    title: 'Test inbox',
    description:
        'A built-in receiver that shows exactly what your systems would get.',
};
