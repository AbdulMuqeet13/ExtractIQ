<?php

namespace App\Actions\Documents;

use App\Enums\DocumentStatus;
use App\Events\DocumentApproved;
use App\Models\Document;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ApproveDocument
{
    public function __construct(private UpdateExtractedFields $updateExtractedFields) {}

    /**
     * Save any final edits, then approve. Documents with unresolved checks
     * need an explicit acknowledgement so nothing slips through by accident.
     *
     * @param  array<string, mixed>  $edits
     *
     * @throws ValidationException
     */
    public function handle(Document $document, User $reviewer, array $edits = [], bool $acknowledgeIssues = false): void
    {
        $this->updateExtractedFields->handle($document, $edits);

        $issueCount = count($document->validation_issues ?? []);

        if ($issueCount > 0 && ! $acknowledgeIssues) {
            throw ValidationException::withMessages([
                'issues' => $issueCount === 1
                    ? 'This document still has 1 unresolved check. Fix it or approve anyway.'
                    : "This document still has {$issueCount} unresolved checks. Fix them or approve anyway.",
            ]);
        }

        $document->forceFill([
            'status' => DocumentStatus::Approved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ])->save();

        DocumentApproved::dispatch($document);
    }
}
