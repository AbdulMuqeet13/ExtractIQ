import { createInertiaApp } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import type { Brand } from '@/types';

void createInertiaApp({
    title: (title, page) => {
        const brandName =
            (page?.props.brand as Brand | undefined)?.name ?? 'ExtractIQ';

        return title ? `${title} · ${brandName}` : brandName;
    },
    layout: (name) => {
        if (name === 'welcome') {
            return null;
        }

        return name.startsWith('auth/') ? AuthLayout : AppLayout;
    },
    progress: {
        color: 'var(--color-primary)',
    },
});
