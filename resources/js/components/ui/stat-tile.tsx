import { Link } from '@inertiajs/react';
import type { ComponentType, ReactNode } from 'react';
import { Card } from '@/components/ui/card';

type StatTileProps = {
    label: string;
    value: ReactNode;
    detail?: ReactNode;
    icon?: ComponentType<{ className?: string }>;
    href?: string;
};

export function StatTile({ label, value, detail, icon: Icon, href }: StatTileProps) {
    const content = (
        <Card className={`h-full p-5 ${href ? 'transition hover:shadow-md hover:ring-primary-300' : ''}`}>
            <div className="flex items-center justify-between">
                <p className="text-sm font-medium text-slate-500">{label}</p>
                {Icon && <Icon className="size-5 text-slate-300" />}
            </div>
            <p className="mt-3 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">{value}</p>
            {detail && <p className="mt-1 text-xs text-slate-500">{detail}</p>}
        </Card>
    );

    return href ? <Link href={href}>{content}</Link> : content;
}

export function StatTileSkeleton() {
    return (
        <Card className="animate-pulse p-5">
            <div className="h-4 w-24 rounded bg-slate-200" />
            <div className="mt-4 h-8 w-16 rounded bg-slate-200" />
            <div className="mt-2 h-3 w-32 rounded bg-slate-100" />
        </Card>
    );
}
