import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger';
type Size = 'sm' | 'md' | 'lg';

const variantClasses: Record<Variant, string> = {
    primary:
        'bg-primary text-primary-foreground shadow-sm hover:bg-primary-700 focus-visible:outline-primary',
    secondary:
        'bg-white text-slate-700 shadow-sm ring-1 ring-slate-300 ring-inset hover:bg-slate-50 focus-visible:outline-primary',
    ghost: 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-primary',
    danger: 'bg-rose-600 text-white shadow-sm hover:bg-rose-700 focus-visible:outline-rose-600',
};

const sizeClasses: Record<Size, string> = {
    sm: 'h-8 gap-1.5 px-3 text-xs',
    md: 'h-9 gap-2 px-4 text-sm',
    lg: 'h-11 gap-2 px-5 text-sm',
};

export function buttonClasses(
    variant: Variant = 'primary',
    size: Size = 'md',
    className?: string,
): string {
    return cn(
        'inline-flex items-center justify-center rounded-lg font-medium whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-60',
        variantClasses[variant],
        sizeClasses[size],
        className,
    );
}

type ButtonProps = ComponentProps<'button'> & {
    variant?: Variant;
    size?: Size;
    loading?: boolean;
};

export function Button({
    variant,
    size,
    loading = false,
    className,
    children,
    disabled,
    type = 'button',
    ...props
}: ButtonProps) {
    return (
        <button
            type={type}
            className={buttonClasses(variant, size, className)}
            disabled={disabled || loading}
            {...props}
        >
            {loading && <Spinner className="size-4" />}
            {children}
        </button>
    );
}

type ButtonLinkProps = Omit<ComponentProps<typeof Link>, 'size'> & {
    variant?: Variant;
    size?: Size;
};

export function ButtonLink({
    variant,
    size,
    className,
    ...props
}: ButtonLinkProps) {
    return (
        <Link
            className={buttonClasses(variant, size, className as string)}
            {...props}
        />
    );
}
