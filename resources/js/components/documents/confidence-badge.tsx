import { Badge } from '@/components/ui/badge';
import type { Confidence } from '@/types';

const tones = { high: 'success', medium: 'warning', low: 'danger' } as const;
const labels = {
    high: 'High confidence',
    medium: 'Medium confidence',
    low: 'Low confidence',
};

export function ConfidenceBadge({
    confidence,
}: {
    confidence: Confidence | null;
}) {
    if (!confidence) {
        return null;
    }

    return <Badge tone={tones[confidence]}>{labels[confidence]}</Badge>;
}
