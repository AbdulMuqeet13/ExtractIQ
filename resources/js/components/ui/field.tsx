import type { ReactNode } from 'react';
import { InputError } from '@/components/ui/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type FieldProps = {
    label: string;
    htmlFor: string;
    error?: string;
    hint?: ReactNode;
    action?: ReactNode;
    className?: string;
    children: ReactNode;
};

export function Field({
    label,
    htmlFor,
    error,
    hint,
    action,
    className,
    children,
}: FieldProps) {
    return (
        <div className={cn('grid gap-1.5', className)}>
            <div className="flex items-center justify-between">
                <Label htmlFor={htmlFor}>{label}</Label>
                {action}
            </div>
            {children}
            {hint && !error && (
                <p className="text-xs text-slate-500">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}
