<?php

namespace App\Http\Requests;

use App\Enums\BusinessRule;
use App\Enums\FieldDataType;
use App\Models\DocumentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the form builder payload for creating or updating a document type.
 */
class SaveDocumentTypeRequest extends FormRequest
{
    private const string KEY_PATTERN = '/^[a-z][a-z0-9_]*$/';

    /**
     * Uses the gate directly so another workspace's type responds with 404.
     */
    public function authorize(): bool
    {
        $documentType = $this->documentType();

        Gate::authorize($documentType === null ? 'create' : 'update', $documentType ?? DocumentType::class);

        return true;
    }

    /**
     * Normalise optional parts so the rules only deal with one shape.
     */
    protected function prepareForValidation(): void
    {
        $fields = $this->input('fields');

        if (is_array($fields)) {
            $this->merge(['fields' => array_map(function (mixed $field): mixed {
                if (! is_array($field)) {
                    return $field;
                }

                $field['is_required'] = filter_var($field['is_required'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if (($field['data_type'] ?? null) !== FieldDataType::Table->value) {
                    $field['columns'] = null;
                }

                return $field;
            }, $fields)]);
        }

        $this->merge(['business_rules' => $this->input('business_rules') ?? []]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $documentType = $this->documentType();

        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'minutes_per_document' => ['required', 'integer', 'min:1', 'max:240'],
            'fields' => ['required', 'array', 'min:1', 'max:40'],
            'fields.*.id' => $documentType === null
                ? ['prohibited']
                : ['nullable', 'integer', Rule::exists('document_type_fields', 'id')->where('document_type_id', $documentType->id)],
            'fields.*.label' => ['required', 'string', 'max:80'],
            'fields.*.key' => ['required', 'string', 'max:60', 'regex:'.self::KEY_PATTERN, 'distinct'],
            'fields.*.data_type' => ['required', Rule::enum(FieldDataType::class)],
            'fields.*.is_required' => ['boolean'],
            'fields.*.description' => ['nullable', 'string', 'max:300'],
            'fields.*.columns' => ['nullable', 'required_if:fields.*.data_type,'.FieldDataType::Table->value, 'array', 'min:1', 'max:12'],
            'fields.*.columns.*.key' => ['required', 'string', 'max:60', 'regex:'.self::KEY_PATTERN],
            'fields.*.columns.*.label' => ['required', 'string', 'max:80'],
            'fields.*.columns.*.data_type' => ['required', Rule::in(array_column(FieldDataType::columnTypes(), 'value'))],
            'fields.*.columns.*.description' => ['nullable', 'string', 'max:300'],
            'business_rules' => ['array', 'max:10'],
            'business_rules.*.rule' => ['required', Rule::enum(BusinessRule::class), 'distinct'],
            'business_rules.*.fields' => ['required', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fields.required' => 'Add at least one field.',
            'fields.*.key.regex' => 'Keys use lowercase letters, numbers and underscores, starting with a letter.',
            'fields.*.key.distinct' => 'Each field needs a unique key.',
            'fields.*.columns.required_if' => 'Tables need at least one column.',
            'fields.*.columns.*.key.regex' => 'Keys use lowercase letters, numbers and underscores, starting with a letter.',
            'business_rules.*.rule.distinct' => 'This rule is already added.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'fields.*.label' => 'label',
            'fields.*.key' => 'key',
            'fields.*.data_type' => 'type',
            'fields.*.columns.*.label' => 'column label',
            'fields.*.columns.*.key' => 'column key',
            'minutes_per_document' => 'minutes per document',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->validateColumnKeys($validator);
                $this->validateRuleMappings($validator);
            },
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     description: string|null,
     *     minutes_per_document: int,
     *     fields: list<array{id: int|null, key: string, label: string, data_type: FieldDataType, is_required: bool, description: string|null, columns: list<array{key: string, label: string, data_type: string, description: string|null}>|null}>,
     *     business_rules: list<array{rule: string, fields: array<string, string>}>
     * }
     */
    public function documentTypeAttributes(): array
    {
        /** @var list<array<string, mixed>> $fields */
        $fields = $this->validated('fields');
        /** @var list<array{rule: string, fields: array<string, mixed>}> $rules */
        $rules = $this->validated('business_rules', []);

        return [
            'name' => $this->string('name')->trim()->toString(),
            'description' => $this->filled('description') ? $this->string('description')->trim()->toString() : null,
            'minutes_per_document' => $this->integer('minutes_per_document'),
            'fields' => array_map(fn (array $field): array => [
                'id' => isset($field['id']) ? (int) $field['id'] : null,
                'key' => (string) $field['key'],
                'label' => trim((string) $field['label']),
                'data_type' => FieldDataType::from($field['data_type']),
                'is_required' => (bool) $field['is_required'],
                'description' => filled($field['description'] ?? null) ? trim((string) $field['description']) : null,
                'columns' => $field['columns'] === null ? null : array_map(fn (array $column): array => [
                    'key' => (string) $column['key'],
                    'label' => trim((string) $column['label']),
                    'data_type' => (string) $column['data_type'],
                    'description' => filled($column['description'] ?? null) ? trim((string) $column['description']) : null,
                ], array_values($field['columns'])),
            ], $fields),
            'business_rules' => array_map(fn (array $configuredRule): array => [
                'rule' => $configuredRule['rule'],
                'fields' => array_map('strval', array_intersect_key(
                    $configuredRule['fields'],
                    BusinessRule::from($configuredRule['rule'])->parameters(),
                )),
            ], $rules),
        ];
    }

    private function documentType(): ?DocumentType
    {
        $documentType = $this->route('document_type');

        return $documentType instanceof DocumentType ? $documentType : null;
    }

    private function validateColumnKeys(Validator $validator): void
    {
        foreach ($this->input('fields') as $fieldIndex => $field) {
            $seen = [];

            foreach ($field['columns'] ?? [] as $columnIndex => $column) {
                if (in_array($column['key'], $seen, true)) {
                    $validator->errors()->add("fields.{$fieldIndex}.columns.{$columnIndex}.key", 'Each column needs a unique key.');
                }

                $seen[] = $column['key'];
            }
        }
    }

    /**
     * Every rule parameter must point at a field (or table column) of a type
     * the rule can work with.
     */
    private function validateRuleMappings(Validator $validator): void
    {
        $fieldsByKey = $this->collect('fields')->keyBy('key');

        foreach ($this->input('business_rules') as $ruleIndex => $configuredRule) {
            $rule = BusinessRule::from($configuredRule['rule']);

            foreach ($rule->parameters() as $parameter => $definition) {
                $selected = $configuredRule['fields'][$parameter] ?? null;
                $errorKey = "business_rules.{$ruleIndex}.fields.{$parameter}";
                $acceptedTypes = array_column($definition['accepts'], 'value');
                $typeList = implode(' or ', array_map(fn (FieldDataType $type): string => mb_strtolower($type->label()), $definition['accepts']));

                if (blank($selected)) {
                    $validator->errors()->add($errorKey, "Choose the {$definition['label']}.");

                    continue;
                }

                if ($definition['kind'] === 'field') {
                    $field = $fieldsByKey->get($selected);

                    if ($field === null || ! in_array($field['data_type'], $acceptedTypes, true)) {
                        $validator->errors()->add($errorKey, "Choose a {$typeList} field.");
                    }

                    continue;
                }

                $tableKey = $configuredRule['fields'][$definition['table'] ?? ''] ?? null;
                $columns = $fieldsByKey->get($tableKey)['columns'] ?? null;
                $column = is_array($columns) ? collect($columns)->firstWhere('key', $selected) : null;

                if ($column === null || ! in_array($column['data_type'], $acceptedTypes, true)) {
                    $validator->errors()->add($errorKey, "Choose a {$typeList} column from the line items table.");
                }
            }
        }
    }
}
