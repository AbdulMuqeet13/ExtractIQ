<?php

namespace App\Services\Webhooks;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use App\Models\ExtractedField;

/**
 * The JSON sent to a client's system when a document is approved.
 */
class WebhookPayloadBuilder
{
    public const string APPROVED_EVENT = 'document.approved';

    public const string TEST_EVENT = 'webhook.test';

    /**
     * @return array<string, mixed>
     */
    public function forApprovedDocument(Document $document): array
    {
        $document->loadMissing(['documentType', 'extractedFields', 'reviewer']);

        return [
            'event' => self::APPROVED_EVENT,
            'document' => [
                'id' => $document->id,
                'file_name' => $document->original_name,
                'document_type' => $document->documentType === null ? null : [
                    'id' => $document->documentType->id,
                    'name' => $document->documentType->name,
                    'slug' => $document->documentType->slug,
                ],
                'approved_at' => $document->reviewed_at?->toIso8601String(),
                'approved_by' => $document->reviewer?->name,
                'data' => $document->extractedFields->mapWithKeys(fn (ExtractedField $field): array => [$field->key => $field->value])->all(),
                'fields' => $document->extractedFields->map(fn (ExtractedField $field): array => [
                    'key' => $field->key,
                    'label' => $field->label,
                    'type' => $field->data_type->value,
                    'value' => $field->value,
                    'confidence' => $field->confidence?->value,
                    'edited_by_reviewer' => $field->was_edited,
                ])->all(),
                'unresolved_checks' => array_column($document->validation_issues ?? [], 'message'),
            ],
        ];
    }

    /**
     * An example payload so a receiver can be tested before any real approval.
     *
     * @return array<string, mixed>
     */
    public function sample(DocumentType $documentType): array
    {
        $documentType->loadMissing('fields');

        return [
            'event' => self::TEST_EVENT,
            'document' => [
                'id' => 0,
                'file_name' => 'sample.pdf',
                'document_type' => ['id' => $documentType->id, 'name' => $documentType->name, 'slug' => $documentType->slug],
                'approved_at' => now()->toIso8601String(),
                'approved_by' => 'Test sender',
                'data' => $documentType->fields->mapWithKeys(fn (DocumentTypeField $field): array => [$field->key => null])->all(),
                'fields' => [],
                'unresolved_checks' => [],
            ],
        ];
    }
}
