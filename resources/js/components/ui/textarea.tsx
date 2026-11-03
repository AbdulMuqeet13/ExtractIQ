import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export function Textarea({ className, rows = 3, ...props }: ComponentProps<'textarea'>) {
    return (
        <textarea
            rows={rows}
            className={cn(
                'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm ring-1 ring-slate-300 ring-inset placeholder:text-slate-400 focus:ring-2 focus:ring-primary focus:outline-none aria-invalid:ring-rose-400',
                className,
            )}
            {...props}
        />
    );
}
