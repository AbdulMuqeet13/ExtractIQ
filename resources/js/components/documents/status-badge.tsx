import { Badge } from '@/components/ui/badge';
import type { BadgeTone } from '@/components/ui/badge';
import { Spinner } from '@/components/ui/spinner';
import type { DocumentStatus } from '@/types';

const tones: Record<DocumentStatus, BadgeTone> = {
    queued: 'neutral',
    processing: 'info',
    needs_review: 'warning',
    approved: 'success',
    rejected: 'danger',
    failed: 'danger',
};

export function StatusBadge({
    status,
    label,
}: {
    status: DocumentStatus;
    label: string;
}) {
    return (
        <Badge tone={tones[status]}>
            {(status === 'queued' || status === 'processing') && (
                <Spinner className="size-3" />
            )}
            {label}
        </Badge>
    );
}
