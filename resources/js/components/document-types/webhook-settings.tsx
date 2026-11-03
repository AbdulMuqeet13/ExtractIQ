import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button, ButtonLink } from '@/components/ui/button';
import { Card, CardBody, CardFooter, CardHeader } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { CopyButton } from '@/components/ui/copy-button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    secret as rotateSecret,
    test as sendTest,
    update,
} from '@/routes/document-types/webhook';
import { index as deliveries } from '@/routes/webhooks';

export type WebhookConfig = {
    enabled: boolean;
    url: string | null;
    secret: string | null;
    inbox_url: string;
};

export function WebhookSettings({
    documentTypeId,
    webhook,
}: {
    documentTypeId: number;
    webhook: WebhookConfig;
}) {
    const form = useForm({
        webhook_enabled: webhook.enabled,
        webhook_url: webhook.url ?? '',
    });
    const [showSecret, setShowSecret] = useState(false);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(update.url(documentTypeId), { preserveScroll: true });
    }

    return (
        <Card>
            <CardHeader
                title="Webhook"
                description="When a reviewer approves a document of this type, its data is POSTed as signed JSON to your ERP, accounting or HR system."
                action={
                    <ButtonLink href={deliveries()} variant="ghost" size="sm">
                        Delivery log
                    </ButtonLink>
                }
            />
            <form onSubmit={submit}>
                <CardBody className="space-y-5">
                    <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <Checkbox
                            checked={form.data.webhook_enabled}
                            onChange={(event) =>
                                form.setData(
                                    'webhook_enabled',
                                    event.target.checked,
                                )
                            }
                        />
                        Send approved documents to a webhook
                    </label>

                    <Field
                        label="Endpoint URL"
                        htmlFor="webhook_url"
                        error={form.errors.webhook_url}
                        hint={
                            <button
                                type="button"
                                className="font-medium text-primary hover:text-primary-700"
                                onClick={() =>
                                    form.setData((data) => ({
                                        ...data,
                                        webhook_url: webhook.inbox_url,
                                        webhook_enabled: true,
                                    }))
                                }
                            >
                                No receiver yet? Use your built-in test inbox
                            </button>
                        }
                    >
                        <Input
                            id="webhook_url"
                            type="url"
                            value={form.data.webhook_url}
                            onChange={(event) =>
                                form.setData('webhook_url', event.target.value)
                            }
                            placeholder="https://erp.example.com/hooks/extractiq"
                            aria-invalid={Boolean(form.errors.webhook_url)}
                        />
                    </Field>

                    {webhook.secret && (
                        <div>
                            <p className="mb-1.5 text-sm font-medium text-slate-700">
                                Signing secret
                            </p>
                            <div className="flex flex-wrap items-center gap-2">
                                <code className="min-w-0 flex-1 truncate rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700 ring-1 ring-slate-200">
                                    {showSecret
                                        ? webhook.secret
                                        : '•'.repeat(32)}
                                </code>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => setShowSecret(!showSecret)}
                                >
                                    {showSecret ? 'Hide' : 'Reveal'}
                                </Button>
                                <CopyButton value={webhook.secret} />
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() =>
                                        router.post(
                                            rotateSecret.url(documentTypeId),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Rotate
                                </Button>
                            </div>
                            <p className="mt-1.5 text-xs text-slate-500">
                                Each request carries{' '}
                                <code>
                                    X-ExtractIQ-Signature: sha256=HMAC(timestamp
                                    + "." + body)
                                </code>{' '}
                                and <code>X-ExtractIQ-Timestamp</code>. Verify
                                both before trusting the data.
                            </p>
                        </div>
                    )}
                </CardBody>
                <CardFooter>
                    {webhook.url && (
                        <Button
                            variant="secondary"
                            onClick={() =>
                                router.post(
                                    sendTest.url(documentTypeId),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                            className="mr-auto"
                        >
                            Send test
                        </Button>
                    )}
                    <Button type="submit" loading={form.processing}>
                        Save webhook
                    </Button>
                </CardFooter>
            </form>
        </Card>
    );
}
