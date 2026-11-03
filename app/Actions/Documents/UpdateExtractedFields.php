<?php

namespace App\Actions\Documents;

use App\Models\Document;
use App\Models\ExtractedField;
use App\Services\DocumentTypes\BusinessRuleChecker;
use App\Services\Extraction\FieldValueNormalizer;
use Illuminate\Support\Facades\DB;

/**
 * Saves reviewer edits, then re-runs normalisation, required-field checks and
 * business rules so the document's issues always reflect the current values.
 */
class UpdateExtractedFields
{
    public function __construct(
        private FieldValueNormalizer $normalizer,
        private BusinessRuleChecker $ruleChecker,
    ) {}

    /**
     * @param  array<string, mixed>  $edits  New values keyed by field key. Unknown keys are ignored.
     */
    public function handle(Document $document, array $edits = []): void
    {
        $document->loadMissing(['extractedFields', 'documentType.fields']);
        $requiredKeys = $document->documentType?->fields->where('is_required', true)->pluck('key')->all() ?? [];

        $values = [];
        $fieldIssues = [];

        foreach ($document->extractedFields as $field) {
            if (array_key_exists($field->key, $edits)) {
                $normalized = $this->normalizer->normalize($field->data_type, $edits[$field->key], $field->columns);
                $field->value = $normalized['value'];
                $field->was_edited = $this->differs($field->value, $field->ai_value);
            } else {
                $normalized = $this->normalizer->normalize($field->data_type, $field->value, $field->columns);
            }

            $issues = $normalized['issues'];

            if (in_array($field->key, $requiredKeys, true) && $field->value === null) {
                $issues[] = "{$field->label} is required but was not found.";
            }

            $values[$field->key] = $field->value;
            $fieldIssues[$field->key] = $issues;
        }

        $documentIssues = [];

        foreach ($fieldIssues as $key => $issues) {
            foreach ($issues as $message) {
                $documentIssues[] = ['type' => 'field', 'message' => $message, 'fields' => [$key], 'rows' => []];
            }
        }

        if ($document->documentType !== null) {
            foreach ($this->ruleChecker->check($document->documentType, $values) as $violation) {
                $documentIssues[] = ['type' => 'rule', ...$violation->toArray()];

                foreach ($violation->fieldKeys as $key) {
                    $fieldIssues[$key][] = $violation->message;
                }
            }
        }

        DB::transaction(function () use ($document, $fieldIssues, $documentIssues): void {
            $document->extractedFields->each(function (ExtractedField $field) use ($fieldIssues): void {
                $field->issues = $fieldIssues[$field->key] ?? [];
                $field->save();
            });

            $document->forceFill(['validation_issues' => $documentIssues])->save();
        });
    }

    /**
     * Compare values the way they are stored, so 1180 and 1180.0 count as the same.
     */
    private function differs(mixed $value, mixed $aiValue): bool
    {
        return json_encode($this->canonical($value)) !== json_encode($this->canonical($aiValue));
    }

    private function canonical(mixed $value): mixed
    {
        if (is_int($value) || is_float($value)) {
            return round((float) $value, 6);
        }

        if (is_array($value)) {
            return array_map($this->canonical(...), $value);
        }

        return $value;
    }
}
