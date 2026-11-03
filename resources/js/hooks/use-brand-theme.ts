import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Keeps the brand CSS variables in sync after client-side navigations, such
 * as right after an admin saves a new primary color. The root view sets them
 * for the first paint.
 */
export function useBrandTheme(): void {
    const { brand } = usePage().props;

    useEffect(() => {
        const root = document.documentElement;
        root.style.setProperty('--brand-primary', brand.primaryColor);
        root.style.setProperty(
            '--brand-primary-foreground',
            brand.primaryForeground,
        );
    }, [brand.primaryColor, brand.primaryForeground]);
}
