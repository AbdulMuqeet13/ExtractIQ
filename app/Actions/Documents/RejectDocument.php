<?php

namespace App\Actions\Documents;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;

class RejectDocument
{
    public function handle(Document $document, User $reviewer, string $reason): void
    {
        $document->forceFill([
            'status' => DocumentStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ])->save();
    }
}
