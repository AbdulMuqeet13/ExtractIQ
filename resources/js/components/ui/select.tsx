import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export function Select({ className, children, ...props }: ComponentProps<'select'>) {
    return (
        <select
            className={cn(
                'block h-10 w-full rounded-lg border-0 bg-white py-0 pr-8 pl-3 text-sm text-slate-900 shadow-sm ring-1 ring-slate-300 ring-inset focus:ring-2 focus:ring-primary focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-50 aria-invalid:ring-rose-400',
                className,
            )}
            {...props}
        >
            {children}
        </select>
    );
}
