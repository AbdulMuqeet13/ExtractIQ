import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AppLogo } from '@/components/app-logo';
import { Toaster } from '@/components/toaster';
import { useBrandTheme } from '@/hooks/use-brand-theme';
import { home } from '@/routes';

export default function AuthLayout({
    title,
    description,
    children,
}: {
    title?: string;
    description?: string;
    children: ReactNode;
}) {
    useBrandTheme();

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-primary-50 to-slate-50 px-4 py-12">
            <div className="w-full max-w-md">
                <Link href={home.url()} className="mb-8 flex justify-center">
                    <AppLogo className="[&>span:last-child]:text-xl" />
                </Link>
                <div className="rounded-2xl bg-white px-6 py-8 shadow-sm ring-1 ring-slate-200 sm:px-10">
                    {title && (
                        <div className="mb-6 text-center">
                            <h1 className="text-xl font-semibold tracking-tight text-slate-900">
                                {title}
                            </h1>
                            {description && (
                                <p className="mt-1.5 text-sm text-slate-500">
                                    {description}
                                </p>
                            )}
                        </div>
                    )}
                    {children}
                </div>
            </div>
            <Toaster />
        </div>
    );
}
