import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { edit as editBranding } from '@/routes/branding';
import { edit as editProfile } from '@/routes/profile';

export function SettingsNav() {
    const { url, props } = usePage();
    const tabs = [
        { label: 'Profile', href: editProfile.url() },
        ...(props.auth.user?.isAdmin
            ? [{ label: 'Branding', href: editBranding.url() }]
            : []),
    ];

    return (
        <nav className="mb-8 flex gap-1 border-b border-slate-200">
            {tabs.map((tab) => (
                <Link
                    key={tab.href}
                    href={tab.href}
                    className={cn(
                        '-mb-px border-b-2 px-4 py-2.5 text-sm font-medium transition-colors',
                        url.startsWith(tab.href)
                            ? 'border-primary text-primary-800'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700',
                    )}
                >
                    {tab.label}
                </Link>
            ))}
        </nav>
    );
}
