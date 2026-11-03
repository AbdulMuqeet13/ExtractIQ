import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import {
    CheckCircleIcon,
    InformationIcon,
    XCircleIcon,
    XMarkIcon,
} from '@/components/icons';
import type { Toast } from '@/types';

type QueuedToast = Toast & { id: number };

const toastIcons = {
    success: <CheckCircleIcon className="size-5 text-emerald-500" />,
    error: <XCircleIcon className="size-5 text-rose-500" />,
    info: <InformationIcon className="size-5 text-sky-500" />,
};

export function Toaster() {
    const [toasts, setToasts] = useState<QueuedToast[]>([]);

    useEffect(() => {
        return router.on('flash', (event) => {
            const toast = event.detail.flash.toast;

            if (!toast) {
                return;
            }

            const id = Date.now() + Math.random();
            setToasts((current) => [...current, { ...toast, id }]);
            window.setTimeout(() => dismiss(id), 5000);
        });
    }, []);

    function dismiss(id: number) {
        setToasts((current) => current.filter((toast) => toast.id !== id));
    }

    return (
        <div
            aria-live="polite"
            className="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6"
        >
            {toasts.map((toast) => (
                <div
                    key={toast.id}
                    className="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl bg-white p-4 shadow-lg ring-1 ring-slate-200"
                >
                    {toastIcons[toast.type]}
                    <p className="flex-1 text-sm text-slate-700">
                        {toast.message}
                    </p>
                    <button
                        type="button"
                        onClick={() => dismiss(toast.id)}
                        className="text-slate-400 hover:text-slate-600"
                    >
                        <span className="sr-only">Dismiss</span>
                        <XMarkIcon className="size-4" />
                    </button>
                </div>
            ))}
        </div>
    );
}
