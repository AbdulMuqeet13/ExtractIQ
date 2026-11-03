<?php

namespace App\Http\Resources;

use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DocumentType
 */
class DocumentTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'is_builtin' => $this->isBuiltin(),
            'minutes_per_document' => $this->minutes_per_document,
            'fields_count' => $this->whenCounted('fields'),
            'business_rules' => $this->business_rules ?? [],
            'fields' => $this->whenLoaded('fields', fn () => $this->fields->map(fn (DocumentTypeField $field): array => [
                'id' => $field->id,
                'key' => $field->key,
                'label' => $field->label,
                'data_type' => $field->data_type->value,
                'description' => $field->description,
                'is_required' => $field->is_required,
                'columns' => $field->columns,
            ])),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
