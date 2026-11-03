import { Link, usePage } from '@inertiajs/react';
import type { ComponentType, ReactNode } from 'react';
import { useState } from 'react';
import { AppLogo } from '@/components/app-logo';
import {
    ChartIcon,
    DocumentIcon,
    DownloadIcon,
    ShieldCheckIcon,
    HomeIcon,
    LogoutIcon,
    MenuIcon,
    SquaresIcon,
    SwatchIcon,
    UploadIcon,
    UserIcon,
    XMarkIcon,
} from '@/components/icons';
import { Toaster } from '@/components/toaster';
import { useBrandTheme } from '@/hooks/use-brand-theme';
import { cn } from '@/lib/utils';
import { dashboard, logout } from '@/routes';
import { usage as aiUsage } from '@/routes/admin';
import { edit as editBranding } from '@/routes/branding';
import { index as documentTypesIndex } from '@/routes/document-types';
import {
    create as uploadDocuments,
    index as documentsIndex,
} from '@/routes/documents';
import { index as exportsIndex } from '@/routes/exports';
import { index as webhooksIndex } from '@/routes/webhooks';
import { edit as editProfile } from '@/routes/profile';

type NavItem = {
    label: string;
    href: string;
    icon: ComponentType<{ className?: string }>;
    adminOnly?: boolean;
};

const mainNavigation: NavItem[] = [
    { label: 'Dashboard', href: dashboard.url(), icon: HomeIcon },
    { label: 'Upload', href: uploadDocuments.url(), icon: UploadIcon },
    { label: 'Documents', href: documentsIndex.url(), icon: DocumentIcon },
    {
        label: 'Document types',
        href: documentTypesIndex.url(),
        icon: SquaresIcon,
    },
    { label: 'Exports', href: exportsIndex.url(), icon: DownloadIcon },
    { label: 'Webhooks', href: webhooksIndex.url(), icon: ShieldCheckIcon },
    {
        label: 'AI usage',
        href: aiUsage.url(),
        icon: ChartIcon,
        adminOnly: true,
    },
];

const settingsNavigation: NavItem[] = [
    { label: 'Profile', href: editProfile.url(), icon: UserIcon },
    {
        label: 'Branding',
        href: editBranding.url(),
        icon: SwatchIcon,
        adminOnly: true,
    },
];

export default function AppLayout({
    title,
    description,
    children,
}: {
    title?: string;
    description?: string;
    children: ReactNode;
}) {
    useBrandTheme();
    const [isMobileNavOpen, setIsMobileNavOpen] = useState(false);

    return (
        <div className="min-h-screen">
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-slate-200 bg-white lg:block">
                <Sidebar />
            </aside>

            {isMobileNavOpen && (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <div
                        className="absolute inset-0 bg-slate-900/40"
                        onClick={() => setIsMobileNavOpen(false)}
                    />
                    <aside className="relative h-full w-72 bg-white shadow-xl">
                        <button
                            type="button"
                            onClick={() => setIsMobileNavOpen(false)}
                            className="absolute top-4 right-3 rounded-md p-1.5 text-slate-500 hover:bg-slate-100"
                        >
                            <span className="sr-only">Close navigation</span>
                            <XMarkIcon />
                        </button>
                        <Sidebar onNavigate={() => setIsMobileNavOpen(false)} />
                    </aside>
                </div>
            )}

            <div className="lg:pl-64">
                <header className="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:hidden">
                    <button
                        type="button"
                        onClick={() => setIsMobileNavOpen(true)}
                        className="rounded-md p-1.5 text-slate-600 hover:bg-slate-100"
                    >
                        <span className="sr-only">Open navigation</span>
                        <MenuIcon />
                    </button>
                    <AppLogo />
                </header>

                <DemoBanners />

                <main className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    {title && (
                        <div className="mb-8">
                            <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
                                {title}
                            </h1>
                            {description && (
                                <p className="mt-1 text-sm text-slate-500">
                                    {description}
                                </p>
                            )}
                        </div>
                    )}
                    {children}
                </main>
            </div>

            <Toaster />
        </div>
    );
}

function DemoBanners() {
    const { auth, demo } = usePage().props;

    return (
        <>
            {demo.aiPaused && (
                <div className="bg-amber-50 px-4 py-2.5 text-center text-sm text-amber-900 ring-1 ring-amber-200">
                    Today's AI demo budget has been used up, so new extractions
                    are paused until tomorrow. Reviewing, exporting and webhooks
                    keep working.
                </div>
            )}
            {auth.user?.isDemo && (
                <div className="bg-primary-50 px-4 py-2 text-center text-xs text-primary-800">
                    You're exploring a private demo workspace with sample
                    documents from fictional companies. It's deleted every
                    night.
                </div>
            )}
        </>
    );
}

function Sidebar({ onNavigate }: { onNavigate?: () => void }) {
    const { auth, brand } = usePage().props;
    const user = auth.user;
    const visibleSettings = settingsNavigation.filter(
        (item) => !item.adminOnly || user?.isAdmin,
    );

    return (
        <div className="flex h-full flex-col">
            <div className="flex h-16 items-center px-5">
                <Link href={dashboard.url()} onClick={onNavigate}>
                    <AppLogo />
                </Link>
            </div>

            <nav className="flex-1 space-y-6 overflow-y-auto px-3 py-4">
                <NavSection
                    items={mainNavigation.filter(
                        (item) => !item.adminOnly || user?.isAdmin,
                    )}
                    onNavigate={onNavigate}
                />
                <NavSection
                    heading="Settings"
                    items={visibleSettings}
                    onNavigate={onNavigate}
                />
            </nav>

            {user && (
                <div className="border-t border-slate-200 p-3">
                    <div className="flex items-center gap-3 rounded-lg px-2 py-2">
                        <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-800">
                            {user.name.charAt(0).toUpperCase()}
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm font-medium text-slate-900">
                                {user.name}
                            </p>
                            <p className="truncate text-xs text-slate-500">
                                {user.email}
                            </p>
                        </div>
                        <Link
                            href={logout()}
                            as="button"
                            className="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        >
                            <span className="sr-only">Log out</span>
                            <LogoutIcon className="size-4" />
                        </Link>
                    </div>
                    <a
                        href={`mailto:${brand.supportEmail}`}
                        className="mt-1 block px-2 text-xs text-slate-400 hover:text-slate-600"
                    >
                        Need help? {brand.supportEmail}
                    </a>
                </div>
            )}
        </div>
    );
}

/**
 * The nav link that best matches the current URL, so "/documents/upload"
 * highlights Upload rather than Documents too.
 */
function useActiveHref(): string | null {
    const { url } = usePage();
    const path = url.split('?')[0];

    return (
        [...mainNavigation, ...settingsNavigation]
            .map((item) => item.href)
            .filter((href) => path === href || path.startsWith(`${href}/`))
            .sort((a, b) => b.length - a.length)[0] ?? null
    );
}

function NavSection({
    heading,
    items,
    onNavigate,
}: {
    heading?: string;
    items: NavItem[];
    onNavigate?: () => void;
}) {
    const activeHref = useActiveHref();

    if (items.length === 0) {
        return null;
    }

    return (
        <div>
            {heading && (
                <p className="mb-2 px-3 text-xs font-semibold tracking-wide text-slate-400 uppercase">
                    {heading}
                </p>
            )}
            <ul className="space-y-1">
                {items.map((item) => {
                    const isActive = item.href === activeHref;

                    return (
                        <li key={item.href}>
                            <Link
                                href={item.href}
                                onClick={onNavigate}
                                prefetch
                                className={cn(
                                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    isActive
                                        ? 'bg-primary-50 text-primary-800'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                )}
                            >
                                <item.icon
                                    className={cn(
                                        'size-5',
                                        isActive
                                            ? 'text-primary'
                                            : 'text-slate-400',
                                    )}
                                />
                                {item.label}
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
