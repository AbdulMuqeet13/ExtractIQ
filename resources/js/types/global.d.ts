import type { Auth } from '@/types/auth';
import type { Brand } from '@/types/brand';
import type { Toast } from '@/types';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            brand: Brand;
            auth: Auth;
            status: string | null;
            demo: { enabled: boolean; aiPaused: boolean };
            [key: string]: unknown;
        };
        flashDataType: {
            toast?: Toast;
        };
        layoutProps: {
            title?: string;
            description?: string;
        };
    }
}
