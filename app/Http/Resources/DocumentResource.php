<?php

namespace App\Http\Resources;

use App\Models\Document;
use App\Models\ExtractedField;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Document
 */
class DocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'is_pdf' => $this->isPdf(),
            'size_bytes' => $this->size_bytes,
            'page_count' => $this->page_count,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'is_in_flight' => $this->status->isInFlight(),
            'document_type' => $this->whenLoaded('documentType', fn () => $this->documentType === null ? null : [
                'id' => $this->documentType->id,
                'name' => $this->documentType->name,
            ]),
            'was_auto_detected' => $this->was_auto_detected,
            'classification_confidence' => $this->classification_confidence?->value,
            'issues_count' => count($this->validation_issues ?? []),
            'validation_issues' => $this->validation_issues ?? [],
            'error_message' => $this->error_message,
            'is_sample' => $this->is_sample,
            'created_at' => $this->created_at?->toIso8601String(),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
            'fields' => $this->whenLoaded('extractedFields', fn () => $this->extractedFields->map(fn (ExtractedField $field): array => [
                'id' => $field->id,
                'key' => $field->key,
                'label' => $field->label,
                'data_type' => $field->data_type->value,
                'columns' => $field->columns,
                'value' => $field->value,
                'ai_value' => $field->ai_value,
                'confidence' => $field->confidence?->value,
                'source_snippet' => $field->source_snippet,
                'issues' => $field->issues ?? [],
                'was_edited' => $field->was_edited,
            ])),
        ];
    }
}
