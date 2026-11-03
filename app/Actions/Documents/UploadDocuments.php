<?php

namespace App\Actions\Documents;

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\Extraction\PdfPageCounter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stores uploaded files and queues one extraction job per document.
 */
class UploadDocuments
{
    public function __construct(private PdfPageCounter $pageCounter) {}

    /**
     * @param  list<UploadedFile>  $files
     * @return string The upload batch identifier.
     */
    public function handle(User $user, array $files, ?DocumentType $documentType = null): string
    {
        $batch = (string) Str::uuid();
        $disk = (string) config('extractiq.uploads.disk');

        foreach ($files as $file) {
            $mimeType = (string) $file->getMimeType();

            $document = $user->documents()->create([
                'document_type_id' => $documentType?->id,
                'upload_batch' => $batch,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'disk' => $disk,
                'path' => (string) $file->store("documents/{$user->id}", $disk),
                'mime_type' => $mimeType,
                'size_bytes' => (int) $file->getSize(),
                'page_count' => $mimeType === 'application/pdf' ? $this->pageCounter->count((string) $file->get()) : 1,
                'status' => DocumentStatus::Queued,
            ]);

            ProcessDocument::dispatch($document);
        }

        return $batch;
    }
}
