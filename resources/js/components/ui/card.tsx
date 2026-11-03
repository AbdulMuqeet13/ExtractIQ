import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function Card({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'rounded-xl bg-white shadow-sm ring-1 ring-slate-200',
                className,
            )}
            {...props}
        />
    );
}

export function CardHeader({
    title,
    description,
    action,
}: {
    title: ReactNode;
    description?: ReactNode;
    action?: ReactNode;
}) {
    return (
        <div className="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 className="text-base font-semibold text-slate-900">
                    {title}
                </h2>
                {description && (
                    <p className="mt-1 text-sm text-slate-500">{description}</p>
                )}
            </div>
            {action}
        </div>
    );
}

export function CardBody({ className, ...props }: ComponentProps<'div'>) {
    return <div className={cn('px-6 py-5', className)} {...props} />;
}

export function CardFooter({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'flex items-center justify-end gap-3 rounded-b-xl border-t border-slate-200 bg-slate-50 px-6 py-3',
                className,
            )}
            {...props}
        />
    );
}
