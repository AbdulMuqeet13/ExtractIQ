import { Head, usePage } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { AppLogo } from '@/components/app-logo';
import {
    CheckCircleIcon,
    DownloadIcon,
    SparklesIcon,
    UploadIcon,
} from '@/components/icons';
import { TryDemoButton } from '@/components/try-demo-button';
import { ButtonLink } from '@/components/ui/button';
import { useBrandTheme } from '@/hooks/use-brand-theme';
import { dashboard, login, register } from '@/routes';

type Step = {
    title: string;
    description: string;
    icon: ComponentType<{ className?: string }>;
};

const steps: Step[] = [
    {
        title: 'Upload',
        description:
            'Drop in PDFs or photos of invoices, receipts, CVs and purchase orders, as many as you like.',
        icon: UploadIcon,
    },
    {
        title: 'Extract',
        description:
            'AI reads every document and returns each field with a confidence level and the source text.',
        icon: SparklesIcon,
    },
    {
        title: 'Review',
        description:
            'Low-confidence values and totals that don’t add up are flagged, so reviewers only check what matters.',
        icon: CheckCircleIcon,
    },
    {
        title: 'Export',
        description:
            'Send approved data to Excel, CSV, or straight into your ERP or accounting system via webhook.',
        icon: DownloadIcon,
    },
];

export default function Welcome() {
    useBrandTheme();
    const { auth, brand, demo } = usePage().props;

    return (
        <>
            <Head title="Turn documents into clean data" />

            <div className="min-h-screen bg-gradient-to-b from-primary-50 via-white to-white">
                <header className="mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
                    <AppLogo />
                    <nav className="flex items-center gap-2">
                        {auth.user ? (
                            <ButtonLink href={dashboard()}>
                                Go to dashboard
                            </ButtonLink>
                        ) : (
                            <>
                                <ButtonLink href={login()} variant="ghost">
                                    Log in
                                </ButtonLink>
                                <ButtonLink href={register()}>
                                    Get started
                                </ButtonLink>
                            </>
                        )}
                    </nav>
                </header>

                <main className="mx-auto max-w-6xl px-6">
                    <section className="py-16 text-center sm:py-24">
                        <p className="mx-auto mb-4 inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-medium text-primary-800 shadow-sm ring-1 ring-primary-200">
                            <SparklesIcon className="size-4 text-primary" />
                            AI document extraction with human review
                        </p>
                        <h1 className="mx-auto max-w-3xl text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl">
                            Stop retyping documents.
                            <span className="block text-primary">
                                Start reviewing data.
                            </span>
                        </h1>
                        <p className="mx-auto mt-6 max-w-2xl text-lg text-slate-600">
                            {brand.name} turns invoices, receipts, CVs and
                            purchase orders into clean, structured data. Your
                            team approves it in seconds, then exports it.
                        </p>
                        <div className="mt-10 flex flex-wrap justify-center gap-3">
                            {!auth.user && demo.enabled && <TryDemoButton />}
                            <ButtonLink
                                href={auth.user ? dashboard() : register()}
                                size="lg"
                                variant={
                                    !auth.user && demo.enabled
                                        ? 'secondary'
                                        : 'primary'
                                }
                            >
                                {auth.user
                                    ? 'Open your workspace'
                                    : 'Create a free account'}
                            </ButtonLink>
                            {!auth.user && (
                                <ButtonLink
                                    href={login()}
                                    size="lg"
                                    variant="secondary"
                                >
                                    I already have an account
                                </ButtonLink>
                            )}
                        </div>
                    </section>

                    <section className="grid gap-6 pb-24 sm:grid-cols-2 lg:grid-cols-4">
                        {steps.map((step, index) => (
                            <div
                                key={step.title}
                                className="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200"
                            >
                                <div className="flex size-10 items-center justify-center rounded-lg bg-primary-50 text-primary">
                                    <step.icon />
                                </div>
                                <h2 className="mt-4 text-sm font-semibold text-slate-900">
                                    {index + 1}. {step.title}
                                </h2>
                                <p className="mt-2 text-sm text-slate-600">
                                    {step.description}
                                </p>
                            </div>
                        ))}
                    </section>
                </main>

                <footer className="border-t border-slate-200 py-8 text-center text-sm text-slate-500">
                    Questions?{' '}
                    <a
                        href={`mailto:${brand.supportEmail}`}
                        className="font-medium text-primary hover:text-primary-700"
                    >
                        {brand.supportEmail}
                    </a>
                </footer>
            </div>
        </>
    );
}
