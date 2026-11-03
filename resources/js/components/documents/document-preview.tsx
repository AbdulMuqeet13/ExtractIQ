import { useState } from 'react';
import { ExclamationIcon } from '@/components/icons';
import { file } from '@/routes/documents';
import type { DocumentSummary } from '@/types';

/**
 * The original upload, shown with the browser's built-in PDF viewer or as an image.
 */
export function DocumentPreview({ document }: { document: DocumentSummary }) {
    const [hasError, setHasError] = useState(false);
    const url = file.url(document.id);

    if (hasError) {
        return (
            <div className="flex h-full flex-col items-center justify-center gap-2 p-8 text-center text-sm text-slate-500">
                <ExclamationIcon className="size-6 text-slate-400" />
                The preview could not be loaded.
                <a
                    href={url}
                    target="_blank"
                    rel="noreferrer"
                    className="font-medium text-primary"
                >
                    Open the file in a new tab
                </a>
            </div>
        );
    }

    return document.is_pdf ? (
        <iframe
            src={`${url}#view=FitH`}
            title={document.original_name}
            className="h-full w-full"
        />
    ) : (
        <div className="h-full overflow-auto bg-slate-100 p-4">
            <img
                src={url}
                alt={document.original_name}
                onError={() => setHasError(true)}
                className="mx-auto max-w-full shadow-sm"
            />
        </div>
    );
}
