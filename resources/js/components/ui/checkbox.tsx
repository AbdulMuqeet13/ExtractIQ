import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export function Checkbox({ className, ...props }: ComponentProps<'input'>) {
    return (
        <input
            type="checkbox"
            className={cn(
                'size-4 rounded border-slate-300 text-primary accent-primary focus:ring-primary',
                className,
            )}
            {...props}
        />
    );
}
