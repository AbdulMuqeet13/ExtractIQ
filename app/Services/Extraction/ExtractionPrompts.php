<?php

namespace App\Services\Extraction;

use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use Illuminate\Support\Collection;

/**
 * The instructions sent alongside each document. Kept in one place so prompt
 * changes are easy to review.
 */
class ExtractionPrompts
{
    public function extractionSystem(): string
    {
        return <<<'PROMPT'
            You are a meticulous data-entry specialist. You read business documents and fill in a structured record that a human will review before it reaches an accounting or HR system.

            How to fill in each field:
            - Use only what the document shows. Never invent, guess or carry over values from examples. If a field is absent, set value to null.
            - Copy identifiers (invoice numbers, references, phone numbers) exactly as printed.
            - Write dates as YYYY-MM-DD and amounts as plain decimals without currency symbols or thousands separators.
            - Set confidence to "high" only when the value is printed clearly and unambiguously, "medium" when you inferred or reconstructed it, and "low" when it is a guess or the text is hard to read. Reviewers check medium and low values first, so be honest.
            - Put the exact text you read the value from in source_snippet (at most 200 characters). Use null for tables and for values you calculated.
            - For tables, include every row in document order. Do not add total or subtotal rows as line items.
            PROMPT;
    }

    public function extractionInstruction(DocumentType $documentType): string
    {
        $description = $documentType->description ? " ({$documentType->description})" : '';

        return "This is a {$documentType->name}{$description}. Extract every field in the schema from the attached document.";
    }

    /**
     * @param  list<string>  $errors
     */
    public function repairInstruction(array $errors): string
    {
        return "Your previous answer did not match the required structure:\n- "
            .implode("\n- ", array_slice($errors, 0, 20))
            ."\n\nReturn the complete record again, corrected, following the schema exactly.";
    }

    public function classificationSystem(): string
    {
        return 'You sort incoming business documents into the right category so the correct fields can be extracted. Choose "unknown" rather than forcing a poor match.';
    }

    /**
     * @param  Collection<int, DocumentType>  $documentTypes
     */
    public function classificationInstruction(Collection $documentTypes): string
    {
        $options = $documentTypes->map(function (DocumentType $documentType): string {
            $fields = $documentType->fields->take(8)->map(fn (DocumentTypeField $field): string => $field->label)->implode(', ');

            return "- {$documentType->slug}: {$documentType->name}. ".($documentType->description ?? '')." Typical fields: {$fields}.";
        })->implode("\n");

        return "Which of these document types is the attached document?\n{$options}\n- unknown: none of the above.";
    }
}
