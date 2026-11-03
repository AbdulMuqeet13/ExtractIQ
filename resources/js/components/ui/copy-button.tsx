import { useState } from 'react';
import { Button } from '@/components/ui/button';

export function CopyButton({ value, label = 'Copy' }: { value: string; label?: string }) {
    const [copied, setCopied] = useState(false);

    async function copy() {
        await navigator.clipboard.writeText(value);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 1500);
    }

    return (
        <Button size="sm" variant="secondary" onClick={() => void copy()}>
            {copied ? 'Copied' : label}
        </Button>
    );
}
