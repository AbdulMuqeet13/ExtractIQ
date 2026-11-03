import { Head, Link } from '@inertiajs/react';
import {
    ClockIcon,
    PlusIcon,
    ShieldCheckIcon,
    SquaresIcon,
} from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { ButtonLink } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { create, edit } from '@/routes/document-types';
import type { DocumentType } from '@/types';

export default function DocumentTypesIndex({
    documentTypes,
}: {
    documentTypes: DocumentType[];
}) {
    return (
        <>
            <Head title="Document types" />

            <div className="-mt-4 mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="max-w-2xl text-sm text-slate-500">
                    A document type tells the AI which fields to extract and
                    which checks to run. Built-in types can be edited; add your
                    own for purchase orders, delivery notes or anything else.
                </p>
                <ButtonLink href={create()}>
                    <PlusIcon className="size-4" />
                    New document type
                </ButtonLink>
            </div>

            {documentTypes.length === 0 ? (
                <EmptyState
                    className="bg-white"
                    icon={<SquaresIcon className="size-6" />}
                    title="No document types yet"
                    description="Create a document type to tell the AI which fields to pull out of your documents."
                    action={
                        <ButtonLink href={create()}>
                            Create a document type
                        </ButtonLink>
                    }
                />
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {documentTypes.map((documentType) => (
                        <Link
                            key={documentType.id}
                            href={edit(documentType.id)}
                            prefetch
                            className="group flex flex-col rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:shadow-md hover:ring-primary-300"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <h2 className="text-base font-semibold text-slate-900 group-hover:text-primary-800">
                                    {documentType.name}
                                </h2>
                                {documentType.is_builtin && (
                                    <Badge tone="primary">Built-in</Badge>
                                )}
                            </div>
                            <p className="mt-2 line-clamp-2 flex-1 text-sm text-slate-500">
                                {documentType.description ||
                                    'No description yet.'}
                            </p>
                            <dl className="mt-4 flex flex-wrap gap-x-4 gap-y-1 border-t border-slate-100 pt-4 text-xs text-slate-500">
                                <div className="flex items-center gap-1.5">
                                    <SquaresIcon className="size-4 text-slate-400" />
                                    <dt className="sr-only">Fields</dt>
                                    <dd>{documentType.fields_count} fields</dd>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <ShieldCheckIcon className="size-4 text-slate-400" />
                                    <dt className="sr-only">Checks</dt>
                                    <dd>
                                        {documentType.business_rules.length}{' '}
                                        {documentType.business_rules.length ===
                                        1
                                            ? 'check'
                                            : 'checks'}
                                    </dd>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <ClockIcon className="size-4 text-slate-400" />
                                    <dt className="sr-only">
                                        Manual entry time
                                    </dt>
                                    <dd>
                                        {documentType.minutes_per_document} min
                                        manual entry
                                    </dd>
                                </div>
                            </dl>
                        </Link>
                    ))}
                </div>
            )}
        </>
    );
}

DocumentTypesIndex.layout = { title: 'Document types' };
