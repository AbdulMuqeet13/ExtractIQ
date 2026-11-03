import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function EmptyState({
    icon,
    title,
    description,
    action,
    className,
}: {
    icon?: ReactNode;
    title: string;
    description?: ReactNode;
    action?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 px-6 py-14 text-center',
                className,
            )}
        >
            {icon && (
                <div className="mb-4 flex size-12 items-center justify-center rounded-full bg-primary-50 text-primary">
                    {icon}
                </div>
            )}
            <h3 className="text-sm font-semibold text-slate-900">{title}</h3>
            {description && (
                <p className="mt-1 max-w-sm text-sm text-slate-500">
                    {description}
                </p>
            )}
            {action && <div className="mt-6">{action}</div>}
        </div>
    );
}
