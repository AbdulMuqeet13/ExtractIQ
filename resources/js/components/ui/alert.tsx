import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Tone = 'info' | 'success' | 'warning' | 'error';

const toneClasses: Record<Tone, string> = {
    info: 'bg-sky-50 text-sky-800 ring-sky-200',
    success: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    warning: 'bg-amber-50 text-amber-800 ring-amber-200',
    error: 'bg-rose-50 text-rose-800 ring-rose-200',
};

export function Alert({
    tone = 'info',
    title,
    children,
    className,
}: {
    tone?: Tone;
    title?: ReactNode;
    children?: ReactNode;
    className?: string;
}) {
    return (
        <div
            role={tone === 'error' ? 'alert' : 'status'}
            className={cn(
                'rounded-lg px-4 py-3 text-sm ring-1 ring-inset',
                toneClasses[tone],
                className,
            )}
        >
            {title && <p className="font-medium">{title}</p>}
            {children && <div className={cn(title && 'mt-1')}>{children}</div>}
        </div>
    );
}
