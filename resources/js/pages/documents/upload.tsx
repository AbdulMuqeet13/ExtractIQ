import { Head, useForm, usePage } from '@inertiajs/react';
import type { DragEvent, FormEvent } from 'react';
import { useRef, useState } from 'react';
import {
    DocumentIcon,
    PhotoIcon,
    SparklesIcon,
    UploadIcon,
    XMarkIcon,
} from '@/components/icons';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardBody } from '@/components/ui/card';
import { Field } from '@/components/ui/field';
import { Select } from '@/components/ui/select';
import { formatBytes } from '@/lib/format';
import { cn } from '@/lib/utils';
import { store } from '@/routes/documents';

type UploadProps = {
    documentTypes: { id: number; name: string; description: string | null }[];
    limits: {
        maxFileSizeKb: number;
        maxFiles: number;
        extensions: string[];
        remainingDocuments: number | null;
    };
};

type QueuedFile = { file: File; problem: string | null };

const acceptedMimeTypes = ['application/pdf', 'image/jpeg', 'image/png'];

export default function UploadDocuments({
    documentTypes,
    limits,
}: UploadProps) {
    const { demo } = usePage().props;
    const form = useForm<{ files: File[]; document_type_id: string }>({
        files: [],
        document_type_id: '',
    });
    const [queued, setQueued] = useState<QueuedFile[]>([]);
    const [isDragging, setIsDragging] = useState(false);
    const inputRef = useRef<HTMLInputElement>(null);
    const errors = form.errors as Record<string, string>;
    const maxBytes = limits.maxFileSizeKb * 1024;

    function problemFor(file: File): string | null {
        if (!acceptedMimeTypes.includes(file.type)) {
            return 'Only PDF, JPG and PNG files are supported.';
        }

        if (file.size > maxBytes) {
            return `Larger than the ${formatBytes(maxBytes)} limit.`;
        }

        return null;
    }

    function addFiles(fileList: FileList | null) {
        if (!fileList) {
            return;
        }

        const additions = Array.from(fileList).map((file) => ({
            file,
            problem: problemFor(file),
        }));
        const next = [...queued, ...additions].slice(0, limits.maxFiles);
        setQueued(next);
        form.setData(
            'files',
            next.filter((item) => !item.problem).map((item) => item.file),
        );
        form.clearErrors();
    }

    function removeFile(position: number) {
        const next = queued.filter((_, current) => current !== position);
        setQueued(next);
        form.setData(
            'files',
            next.filter((item) => !item.problem).map((item) => item.file),
        );
    }

    function onDrop(event: DragEvent) {
        event.preventDefault();
        setIsDragging(false);
        addFiles(event.dataTransfer.files);
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(store.url(), { forceFormData: true });
    }

    const selectedType = documentTypes.find(
        (type) => String(type.id) === form.data.document_type_id,
    );
    const fileErrors = Object.entries(errors).filter(([key]) =>
        key.startsWith('files'),
    );
    const validCount = form.data.files.length;

    return (
        <>
            <Head title="Upload documents" />

            <form
                onSubmit={submit}
                className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]"
            >
                <div className="space-y-4">
                    <div
                        onDragOver={(event) => {
                            event.preventDefault();
                            setIsDragging(true);
                        }}
                        onDragLeave={() => setIsDragging(false)}
                        onDrop={onDrop}
                        onClick={() => inputRef.current?.click()}
                        role="button"
                        tabIndex={0}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter' || event.key === ' ') {
                                inputRef.current?.click();
                            }
                        }}
                        className={cn(
                            'flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed bg-white px-6 py-16 text-center transition',
                            isDragging
                                ? 'border-primary bg-primary-50'
                                : 'border-slate-300 hover:border-primary-300 hover:bg-slate-50',
                        )}
                    >
                        <div className="flex size-12 items-center justify-center rounded-full bg-primary-50 text-primary">
                            <UploadIcon className="size-6" />
                        </div>
                        <p className="mt-4 text-sm font-semibold text-slate-900">
                            Drop files here or click to browse
                        </p>
                        <p className="mt-1 text-xs text-slate-500">
                            PDF, JPG or PNG · up to {formatBytes(maxBytes)} each
                            · {limits.maxFiles} files at a time
                        </p>
                        <input
                            ref={inputRef}
                            type="file"
                            multiple
                            accept=".pdf,.jpg,.jpeg,.png"
                            className="sr-only"
                            onChange={(event) => {
                                addFiles(event.target.files);
                                event.target.value = '';
                            }}
                        />
                    </div>

                    {fileErrors.length > 0 && (
                        <Alert
                            tone="error"
                            title="Some files could not be uploaded"
                        >
                            <ul className="list-disc pl-4">
                                {fileErrors.map(([key, message]) => (
                                    <li key={key}>{message}</li>
                                ))}
                            </ul>
                        </Alert>
                    )}

                    {queued.length > 0 && (
                        <Card>
                            <ul className="divide-y divide-slate-100">
                                {queued.map((item, position) => (
                                    <li
                                        key={`${item.file.name}-${position}`}
                                        className="flex items-center gap-3 px-4 py-3"
                                    >
                                        {item.file.type ===
                                        'application/pdf' ? (
                                            <DocumentIcon className="size-5 shrink-0 text-slate-400" />
                                        ) : (
                                            <PhotoIcon className="size-5 shrink-0 text-slate-400" />
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium text-slate-900">
                                                {item.file.name}
                                            </p>
                                            <p
                                                className={cn(
                                                    'text-xs',
                                                    item.problem
                                                        ? 'text-rose-600'
                                                        : 'text-slate-500',
                                                )}
                                            >
                                                {item.problem ??
                                                    formatBytes(item.file.size)}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => removeFile(position)}
                                            disabled={form.processing}
                                            className="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                                        >
                                            <span className="sr-only">
                                                Remove {item.file.name}
                                            </span>
                                            <XMarkIcon className="size-4" />
                                        </button>
                                    </li>
                                ))}
                            </ul>
                            {form.progress && (
                                <div className="border-t border-slate-100 px-4 py-3">
                                    <div className="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            className="h-full rounded-full bg-primary transition-all"
                                            style={{
                                                width: `${form.progress.percentage ?? 0}%`,
                                            }}
                                        />
                                    </div>
                                    <p className="mt-1.5 text-xs text-slate-500">
                                        Uploading…{' '}
                                        {form.progress.percentage ?? 0}%
                                    </p>
                                </div>
                            )}
                        </Card>
                    )}
                </div>

                <Card className="self-start lg:sticky lg:top-8">
                    <CardBody className="space-y-5">
                        <Field
                            label="Document type"
                            htmlFor="document_type_id"
                            error={errors.document_type_id}
                            hint={
                                selectedType
                                    ? selectedType.description
                                    : 'The AI works out the type of each file first. This adds one small extra AI call per file.'
                            }
                        >
                            <Select
                                id="document_type_id"
                                value={form.data.document_type_id}
                                onChange={(event) =>
                                    form.setData(
                                        'document_type_id',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Auto-detect</option>
                                {documentTypes.map((type) => (
                                    <option key={type.id} value={type.id}>
                                        {type.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <div className="flex items-start gap-2 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                            <SparklesIcon className="mt-0.5 size-4 shrink-0 text-primary" />
                            Each file is read by AI in the background. You can
                            keep working; documents appear in the review queue
                            as soon as they are ready.
                        </div>

                        {limits.remainingDocuments !== null && (
                            <p className="text-xs text-slate-500">
                                Demo accounts can hold{' '}
                                {limits.remainingDocuments} more{' '}
                                {limits.remainingDocuments === 1
                                    ? 'document'
                                    : 'documents'}
                                .
                            </p>
                        )}

                        {demo.aiPaused && (
                            <Alert tone="warning">
                                Today's AI budget is used up. New uploads can be
                                processed again tomorrow.
                            </Alert>
                        )}

                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            loading={form.processing}
                            disabled={
                                validCount === 0 ||
                                demo.aiPaused ||
                                limits.maxFiles === 0
                            }
                        >
                            {validCount > 1
                                ? `Upload ${validCount} files`
                                : 'Upload and extract'}
                        </Button>
                    </CardBody>
                </Card>
            </form>
        </>
    );
}

UploadDocuments.layout = {
    title: 'Upload documents',
    description:
        'Invoices, receipts, CVs, purchase orders, or any document type you have set up.',
};
