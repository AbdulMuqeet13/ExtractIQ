import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export function Input({
    className,
    type = 'text',
    ...props
}: ComponentProps<'input'>) {
    return (
        <input
            type={type}
            className={cn(
                'block h-10 w-full rounded-lg border-0 bg-white px-3 text-sm text-slate-900 shadow-sm ring-1 ring-slate-300 ring-inset placeholder:text-slate-400 focus:ring-2 focus:ring-primary focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500 aria-invalid:ring-rose-400',
                className,
            )}
            {...props}
        />
    );
}
