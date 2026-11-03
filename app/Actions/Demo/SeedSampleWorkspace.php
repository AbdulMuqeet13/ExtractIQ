<?php

namespace App\Actions\Demo;

use App\Actions\Documents\UpdateExtractedFields;
use App\Actions\DocumentTypes\ProvisionBuiltinDocumentTypes;
use App\Enums\FieldDataType;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use App\Models\User;
use App\Services\Demo\SampleDocuments;
use App\Services\Demo\SamplePdfRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fills a workspace with pre-extracted sample documents, so the demo shows
 * real review work immediately without spending anything on AI.
 *
 * @phpstan-import-type Sample from SampleDocuments
 */
class SeedSampleWorkspace
{
    public function __construct(
        private SampleDocuments $samples,
        private SamplePdfRenderer $renderer,
        private ProvisionBuiltinDocumentTypes $provisionBuiltinDocumentTypes,
        private UpdateExtractedFields $updateExtractedFields,
    ) {}

    public function handle(User $user): void
    {
        $this->provisionBuiltinDocumentTypes->handle($user);

        /** @var Collection<string, DocumentType> $documentTypes */
        $documentTypes = $user->documentTypes()->whereNotNull('builtin_key')->with('fields')->get()->keyBy('builtin_key');

        foreach ($this->samples->all() as $sample) {
            $documentType = $documentTypes->get($sample['type']);

            if ($documentType !== null) {
                $this->createDocument($user, $documentType, $sample);
            }
        }
    }

    /**
     * @param  Sample  $sample
     */
    private function createDocument(User $user, DocumentType $documentType, array $sample): void
    {
        $disk = (string) config('extractiq.uploads.disk');
        $samplePath = $this->renderer->render($sample);
        $path = "documents/{$user->id}/".Str::uuid().'.pdf';
        Storage::disk($disk)->copy($samplePath, $path);

        $uploadedAt = CarbonImmutable::now()->subDays($sample['uploaded_days_ago'])->subMinutes(random_int(30, 600));
        $reviewedAt = isset($sample['reviewed_days_ago'])
            ? CarbonImmutable::now()->subDays($sample['reviewed_days_ago'])->subMinutes(random_int(5, 300))
            : null;

        $document = new Document;
        $document->forceFill([
            'user_id' => $user->id,
            'document_type_id' => $documentType->id,
            'original_name' => $sample['file_name'],
            'disk' => $disk,
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size_bytes' => (int) Storage::disk($disk)->size($path),
            'page_count' => 1,
            'status' => $sample['status'],
            'attempts' => 1,
            'processing_started_at' => $uploadedAt->addSeconds(5),
            'processed_at' => $uploadedAt->addSeconds(random_int(20, 55)),
            'reviewed_by' => $reviewedAt ? $user->id : null,
            'reviewed_at' => $reviewedAt,
            'rejection_reason' => $sample['rejection_reason'] ?? null,
            'is_sample' => true,
            'created_at' => $uploadedAt,
            'updated_at' => $reviewedAt ?? $uploadedAt,
        ])->save();

        $documentType->fields->each(fn (DocumentTypeField $field) => $document->extractedFields()->create(
            $this->fieldAttributes($field, $sample),
        ));

        $this->updateExtractedFields->handle($document);
    }

    /**
     * @param  Sample  $sample
     * @return array<string, mixed>
     */
    private function fieldAttributes(DocumentTypeField $field, array $sample): array
    {
        $value = $sample['values'][$field->key] ?? null;
        $wasCorrected = array_key_exists($field->key, $sample['ai_values'] ?? []);
        $aiValue = $wasCorrected ? $sample['ai_values'][$field->key] : $value;

        return [
            'document_type_field_id' => $field->id,
            'key' => $field->key,
            'label' => $field->label,
            'data_type' => $field->data_type,
            'position' => $field->position,
            'columns' => $field->columns,
            'ai_value' => $aiValue,
            'value' => $value,
            'confidence' => $value === null && ! isset($sample['confidence'][$field->key]) ? 'low' : ($sample['confidence'][$field->key] ?? 'high'),
            'source_snippet' => $sample['snippets'][$field->key] ?? $this->defaultSnippet($field, $aiValue),
            'was_edited' => $wasCorrected,
        ];
    }

    private function defaultSnippet(DocumentTypeField $field, mixed $value): ?string
    {
        if ($value === null || in_array($field->data_type, [FieldDataType::Table, FieldDataType::List], true)) {
            return null;
        }

        return is_scalar($value) ? Str::limit((string) $value, 120) : null;
    }
}
