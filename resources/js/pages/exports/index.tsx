import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { DownloadIcon } from '@/components/icons';
import { buttonClasses } from '@/components/ui/button';
import { Card, CardBody, CardHeader } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { download } from '@/routes/exports';

type ExportsProps = {
    documentTypes: { id: number; name: string; approved_count: number }[];
};

const formats = [
    {
        value: 'xlsx',
        label: 'Excel (.xlsx)',
        description:
            'One sheet for documents, one per table such as line items.',
    },
    {
        value: 'csv',
        label: 'CSV (.zip)',
        description:
            'The same data as separate CSV files, for any system that imports CSV.',
    },
] as const;

export default function Exports({ documentTypes }: ExportsProps) {
    const firstWithData =
        documentTypes.find((type) => type.approved_count > 0) ??
        documentTypes[0];
    const [documentTypeId, setDocumentTypeId] = useState(
        firstWithData?.id ?? null,
    );
    const [format, setFormat] = useState<'xlsx' | 'csv'>('xlsx');
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');
    const selected = documentTypes.find((type) => type.id === documentTypeId);
    const totalApproved = documentTypes.reduce(
        (sum, type) => sum + type.approved_count,
        0,
    );

    if (totalApproved === 0) {
        return (
            <>
                <Head title="Exports" />
                <EmptyState
                    className="bg-white"
                    icon={<DownloadIcon className="size-6" />}
                    title="Nothing to export yet"
                    description="Only approved documents are exported. Review and approve some documents first."
                />
            </>
        );
    }

    const href = documentTypeId
        ? download.url({
              query: {
                  document_type: documentTypeId,
                  format,
                  ...(from ? { from } : {}),
                  ...(to ? { to } : {}),
              },
          })
        : '#';

    return (
        <>
            <Head title="Exports" />

            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <Card>
                    <CardHeader
                        title="1. Document type"
                        description="Each export contains one document type, so every column means the same thing."
                    />
                    <CardBody className="grid gap-3 sm:grid-cols-2">
                        {documentTypes.map((type) => (
                            <button
                                key={type.id}
                                type="button"
                                onClick={() => setDocumentTypeId(type.id)}
                                disabled={type.approved_count === 0}
                                className={cn(
                                    'rounded-xl p-4 text-left ring-1 transition disabled:cursor-not-allowed disabled:opacity-50',
                                    documentTypeId === type.id
                                        ? 'bg-primary-50 ring-2 ring-primary'
                                        : 'bg-white ring-slate-200 hover:ring-primary-300',
                                )}
                            >
                                <span className="block text-sm font-semibold text-slate-900">
                                    {type.name}
                                </span>
                                <span className="text-xs text-slate-500">
                                    {type.approved_count} approved
                                </span>
                            </button>
                        ))}
                    </CardBody>
                </Card>

                <Card className="self-start lg:sticky lg:top-8">
                    <CardHeader title="2. Format and dates" />
                    <CardBody className="space-y-5">
                        <fieldset className="space-y-2">
                            <legend className="sr-only">Format</legend>
                            {formats.map((option) => (
                                <label
                                    key={option.value}
                                    className={cn(
                                        'flex cursor-pointer gap-3 rounded-lg p-3 ring-1',
                                        format === option.value
                                            ? 'bg-primary-50 ring-primary'
                                            : 'ring-slate-200',
                                    )}
                                >
                                    <input
                                        type="radio"
                                        name="format"
                                        value={option.value}
                                        checked={format === option.value}
                                        onChange={() => setFormat(option.value)}
                                        className="mt-1 accent-primary"
                                    />
                                    <span>
                                        <span className="block text-sm font-medium text-slate-900">
                                            {option.label}
                                        </span>
                                        <span className="text-xs text-slate-500">
                                            {option.description}
                                        </span>
                                    </span>
                                </label>
                            ))}
                        </fieldset>

                        <div className="grid grid-cols-2 gap-3">
                            <Field label="Approved from" htmlFor="from">
                                <Input
                                    id="from"
                                    type="date"
                                    value={from}
                                    max={to || undefined}
                                    onChange={(event) =>
                                        setFrom(event.target.value)
                                    }
                                />
                            </Field>
                            <Field label="to" htmlFor="to">
                                <Input
                                    id="to"
                                    type="date"
                                    value={to}
                                    min={from || undefined}
                                    onChange={(event) =>
                                        setTo(event.target.value)
                                    }
                                />
                            </Field>
                        </div>

                        <a
                            href={href}
                            className={buttonClasses(
                                'primary',
                                'lg',
                                cn(
                                    'w-full',
                                    !selected?.approved_count &&
                                        'pointer-events-none opacity-60',
                                ),
                            )}
                        >
                            <DownloadIcon className="size-4" />
                            Download {selected ? `${selected.name}` : ''}
                        </a>
                        <p className="text-xs text-slate-500">
                            Values starting with =, +, - or @ are escaped so
                            spreadsheets never run them as formulas.
                        </p>
                    </CardBody>
                </Card>
            </div>
        </>
    );
}

Exports.layout = {
    title: 'Exports',
    description:
        'Download approved documents for Excel, accounting or HR systems.',
};
