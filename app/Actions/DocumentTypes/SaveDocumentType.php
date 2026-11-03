<?php

namespace App\Actions\DocumentTypes;

use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates or updates a document type together with its ordered fields.
 */
class SaveDocumentType
{
    /**
     * @param  array{
     *     name: string,
     *     description?: string|null,
     *     minutes_per_document: int,
     *     fields: list<array{id?: int|null, key: string, label: string, data_type: mixed, is_required?: bool, description?: string|null, columns?: list<array<string, mixed>>|null}>,
     *     business_rules?: list<array{rule: string, fields: array<string, string>}>|null
     * }  $attributes
     */
    public function handle(User $owner, array $attributes, ?DocumentType $documentType = null, ?string $builtinKey = null): DocumentType
    {
        return DB::transaction(function () use ($owner, $attributes, $documentType, $builtinKey): DocumentType {
            $documentType ??= $owner->documentTypes()->make([
                'slug' => $this->uniqueSlug($owner, $attributes['name']),
                'builtin_key' => $builtinKey,
            ]);

            $documentType->fill([
                'name' => $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'minutes_per_document' => $attributes['minutes_per_document'],
                'business_rules' => $attributes['business_rules'] ?? [],
            ])->save();

            $this->syncFields($documentType, $attributes['fields']);

            return $documentType->load('fields');
        });
    }

    /**
     * @param  list<array{id?: int|null, key: string, label: string, data_type: mixed, is_required?: bool, description?: string|null, columns?: list<array<string, mixed>>|null}>  $fields
     */
    private function syncFields(DocumentType $documentType, array $fields): void
    {
        $keptIds = array_filter(Arr::pluck($fields, 'id'));

        $documentType->fields()->whereNotIn('id', $keptIds)->delete();

        // Free up keys first so renaming or swapping keys never collides with
        // the unique (document_type_id, key) index mid-update.
        foreach ($documentType->fields()->whereIn('id', $keptIds)->get() as $existingField) {
            $existingField->update(['key' => "__tmp_{$existingField->id}"]);
        }

        foreach ($fields as $position => $field) {
            $documentType->fields()->updateOrCreate(
                ['id' => $field['id'] ?? null],
                [
                    'key' => $field['key'],
                    'label' => $field['label'],
                    'data_type' => $field['data_type'],
                    'description' => $field['description'] ?? null,
                    'is_required' => (bool) ($field['is_required'] ?? false),
                    'position' => $position,
                    'columns' => filled($field['columns'] ?? null) ? $field['columns'] : null,
                ],
            );
        }
    }

    private function uniqueSlug(User $owner, string $name): string
    {
        $base = Str::slug($name) ?: 'document-type';
        $slug = $base;
        $suffix = 2;

        while ($owner->documentTypes()->where('slug', $slug)->exists()) {
            $slug = "{$base}-".$suffix++;
        }

        return $slug;
    }
}
