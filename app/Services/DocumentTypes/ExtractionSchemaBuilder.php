<?php

namespace App\Services\DocumentTypes;

use App\Enums\Confidence;
use App\Enums\FieldDataType;
use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use App\Services\AI\Data\StructuredOutput;
use Illuminate\Support\Str;

/**
 * Turns a document type into the JSON Schema the model must answer with.
 *
 * Every field becomes {value, confidence, source_snippet}. The schema stays
 * within what both providers enforce strictly: every object closes with
 * additionalProperties false and lists all properties as required, optional
 * values are expressed as anyOf with null, and there are no numeric or length
 * constraints.
 */
class ExtractionSchemaBuilder
{
    public function build(DocumentType $documentType): StructuredOutput
    {
        $fields = $documentType->fields;

        $properties = [];

        foreach ($fields as $field) {
            $properties[$field->key] = $this->fieldSchema($field);
        }

        return new StructuredOutput(
            'extract_'.Str::snake(Str::slug($documentType->slug, '_')),
            $this->closedObject($properties),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function fieldSchema(DocumentTypeField $field): array
    {
        $description = trim(implode(' ', array_filter([
            "{$field->label}.",
            $field->description,
            $field->data_type->extractionHint(),
            $field->is_required ? 'This field is expected on every document.' : 'Use null if the document does not contain it.',
        ])));

        return [
            ...$this->closedObject([
                'value' => $this->nullable($this->valueSchema($field)),
                'confidence' => [
                    'type' => 'string',
                    'enum' => array_column(Confidence::cases(), 'value'),
                    'description' => 'high: printed clearly and unambiguous. medium: inferred or partly legible. low: a guess or unreadable.',
                ],
                'source_snippet' => $this->nullable([
                    'type' => 'string',
                    'description' => 'The exact text from the document this value was read from, at most 200 characters. Null for tables or inferred values.',
                ]),
            ]),
            'description' => $description,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function valueSchema(DocumentTypeField $field): array
    {
        return match ($field->data_type) {
            FieldDataType::List => ['type' => 'array', 'items' => ['type' => 'string']],
            FieldDataType::Table => ['type' => 'array', 'items' => $this->rowSchema($field)],
            default => $this->scalarSchema($field->data_type),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function rowSchema(DocumentTypeField $field): array
    {
        $properties = [];

        foreach ($field->tableColumns() as $column) {
            $properties[$column['key']] = [
                ...$this->nullable($this->scalarSchema($column['data_type'])),
                'description' => trim("{$column['label']}. ".($column['description'] ?? '').' '.$column['data_type']->extractionHint()),
            ];
        }

        return $this->closedObject($properties);
    }

    /**
     * @return array{type: string}
     */
    private function scalarSchema(FieldDataType $dataType): array
    {
        return ['type' => $dataType->isNumeric() ? 'number' : 'string'];
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array{anyOf: list<array<string, mixed>>}
     */
    private function nullable(array $schema): array
    {
        return ['anyOf' => [$schema, ['type' => 'null']]];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array{type: string, properties: array<string, mixed>, required: list<string>, additionalProperties: false}
     */
    private function closedObject(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }
}
