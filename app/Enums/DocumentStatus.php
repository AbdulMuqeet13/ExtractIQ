<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case NeedsReview = 'needs_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Queued',
            self::Processing => 'Processing',
            self::NeedsReview => 'Needs review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Failed => 'Failed',
        };
    }

    /**
     * Whether the document is still waiting on the extraction pipeline.
     */
    public function isInFlight(): bool
    {
        return $this === self::Queued || $this === self::Processing;
    }
}
