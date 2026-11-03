<?php

namespace App\Actions\Documents;

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\DocumentType;

/**
 * Queues a document for extraction again, optionally with a different type.
 */
class ReprocessDocument
{
    public function handle(Document $document, ?DocumentType $documentType = null): void
    {
        $document->forceFill([
            'document_type_id' => $documentType->id ?? $document->document_type_id,
            'was_auto_detected' => $documentType === null && $document->was_auto_detected,
            'status' => DocumentStatus::Queued,
            'error_message' => null,
        ])->save();

        ProcessDocument::dispatch($document);
    }
}
