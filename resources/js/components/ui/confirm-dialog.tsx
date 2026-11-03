import type { ReactNode } from 'react';
import { useEffect, useRef } from 'react';
import { Button } from '@/components/ui/button';

type ConfirmDialogProps = {
    open: boolean;
    title: string;
    description?: ReactNode;
    confirmLabel?: string;
    tone?: 'primary' | 'danger';
    processing?: boolean;
    onConfirm: () => void;
    onCancel: () => void;
    children?: ReactNode;
};

/**
 * Accessible modal confirmation built on the native <dialog> element, so
 * focus trapping and Escape-to-close come from the browser.
 */
export function ConfirmDialog({
    open,
    title,
    description,
    confirmLabel = 'Confirm',
    tone = 'primary',
    processing = false,
    onConfirm,
    onCancel,
    children,
}: ConfirmDialogProps) {
    const dialogRef = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = dialogRef.current;

        if (!dialog) {
            return;
        }

        if (open && !dialog.open) {
            dialog.showModal();
        } else if (!open && dialog.open) {
            dialog.close();
        }
    }, [open]);

    return (
        <dialog
            ref={dialogRef}
            onCancel={(event) => {
                event.preventDefault();
                onCancel();
            }}
            className="m-auto w-full max-w-md rounded-2xl bg-white p-0 shadow-xl backdrop:bg-slate-900/40"
        >
            <div className="p-6">
                <h2 className="text-base font-semibold text-slate-900">
                    {title}
                </h2>
                {description && (
                    <div className="mt-2 text-sm text-slate-600">
                        {description}
                    </div>
                )}
                {children && <div className="mt-4">{children}</div>}
            </div>
            <div className="flex justify-end gap-3 rounded-b-2xl bg-slate-50 px-6 py-3">
                <Button variant="secondary" onClick={onCancel}>
                    Cancel
                </Button>
                <Button
                    variant={tone === 'danger' ? 'danger' : 'primary'}
                    loading={processing}
                    onClick={onConfirm}
                >
                    {confirmLabel}
                </Button>
            </div>
        </dialog>
    );
}
