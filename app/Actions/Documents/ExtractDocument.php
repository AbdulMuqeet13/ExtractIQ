<?php

namespace App\Actions\Documents;

use App\Enums\Confidence;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use App\Services\AI\Data\AiAttachment;
use App\Services\DocumentTypes\BusinessRuleChecker;
use App\Services\Extraction\DocumentClassifier;
use App\Services\Extraction\ExtractionException;
use App\Services\Extraction\FieldExtractor;
use App\Services\Extraction\FieldValueNormalizer;
use Illuminate\Support\Facades\DB;

/**
 * Runs the full pipeline for one document: classify (when needed), extract,
 * normalise, validate and store the fields ready for review.
 */
class ExtractDocument
{
    public function __construct(
        private DocumentClassifier $classifier,
        private FieldExtractor $extractor,
        private FieldValueNormalizer $normalizer,
        private BusinessRuleChecker $ruleChecker,
    ) {}

    public function handle(Document $document): void
    {
        $document->forceFill([
            'status' => DocumentStatus::Processing,
            'processing_started_at' => now(),
            'error_message' => null,
            'attempts' => $document->attempts + 1,
        ])->save();

        $limit = (int) config('extractiq.uploads.max_pages');

        if ($document->page_count !== null && $document->page_count > $limit) {
            throw ExtractionException::tooManyPages($document->page_count, $limit);
        }

        $attachment = AiAttachment::fromStorage($document->disk, $document->path, $document->original_name);

        if ($document->document_type_id === null) {
            ['document_type' => $documentType, 'confidence' => $confidence] = $this->classifier->classify($document, $attachment);

            $document->forceFill([
                'document_type_id' => $documentType->id,
                'was_auto_detected' => true,
                'classification_confidence' => $confidence,
            ])->save();
        }

        /** @var DocumentType $documentType */
        $documentType = $document->documentType()->with('fields')->firstOrFail();

        $extraction = $this->extractor->extract($documentType, $attachment, $document->user_id);

        $this->store($document, $documentType, $extraction);
    }

    /**
     * @param  array<string, array{value: mixed, confidence: string, source_snippet: string|null}>  $extraction
     */
    private function store(Document $document, DocumentType $documentType, array $extraction): void
    {
        $fields = [];
        $values = [];
        $issues = [];

        foreach ($documentType->fields as $field) {
            $extracted = $extraction[$field->key] ?? ['value' => null, 'confidence' => Confidence::Low->value, 'source_snippet' => null];
            $normalized = $this->normalizer->normalize($field->data_type, $extracted['value'], $field->columns);
            $fieldIssues = $normalized['issues'];

            if ($field->is_required && $normalized['value'] === null) {
                $fieldIssues[] = "{$field->label} is required but was not found.";
            }

            $values[$field->key] = $normalized['value'];
            $fields[$field->key] = $this->fieldAttributes($field, $extracted, $normalized['value']);
            $fields[$field->key]['issues'] = $fieldIssues;

            foreach ($fieldIssues as $message) {
                $issues[] = ['type' => 'field', 'message' => $message, 'fields' => [$field->key], 'rows' => []];
            }
        }

        foreach ($this->ruleChecker->check($documentType, $values) as $violation) {
            $issues[] = ['type' => 'rule', ...$violation->toArray()];

            foreach ($violation->fieldKeys as $key) {
                $fields[$key]['issues'][] = $violation->message;
            }
        }

        DB::transaction(function () use ($document, $fields, $issues): void {
            $document->extractedFields()->delete();
            $document->extractedFields()->createMany(array_values($fields));

            $document->forceFill([
                'status' => DocumentStatus::NeedsReview,
                'validation_issues' => $issues,
                'processed_at' => now(),
                'error_message' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejection_reason' => null,
            ])->save();
        });
    }

    /**
     * @param  array{value: mixed, confidence: string, source_snippet: string|null}  $extracted
     * @return array<string, mixed>
     */
    private function fieldAttributes(DocumentTypeField $field, array $extracted, mixed $value): array
    {
        return [
            'document_type_field_id' => $field->id,
            'key' => $field->key,
            'label' => $field->label,
            'data_type' => $field->data_type,
            'position' => $field->position,
            'columns' => $field->columns,
            'ai_value' => $value,
            'value' => $value,
            'confidence' => Confidence::tryFrom($extracted['confidence']) ?? Confidence::Low,
            'source_snippet' => filled($extracted['source_snippet']) ? mb_substr((string) $extracted['source_snippet'], 0, 500) : null,
            'was_edited' => false,
        ];
    }
}
