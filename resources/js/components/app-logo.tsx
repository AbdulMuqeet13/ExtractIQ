import { usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export function AppLogo({
    className,
    showName = true,
}: {
    className?: string;
    showName?: boolean;
}) {
    const { brand } = usePage().props;

    return (
        <span className={cn('flex items-center gap-2.5', className)}>
            {brand.logoUrl ? (
                <img
                    src={brand.logoUrl}
                    alt={`${brand.name} logo`}
                    className="h-8 w-auto max-w-32 object-contain"
                />
            ) : (
                <span className="flex size-8 items-center justify-center rounded-lg bg-primary text-sm font-bold text-primary-foreground">
                    {brand.name.charAt(0).toUpperCase()}
                </span>
            )}
            {showName && (
                <span className="truncate text-base font-semibold tracking-tight text-slate-900">
                    {brand.name}
                </span>
            )}
        </span>
    );
}
