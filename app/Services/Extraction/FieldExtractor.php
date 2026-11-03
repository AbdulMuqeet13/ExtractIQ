<?php

namespace App\Services\Extraction;

use App\Enums\AiFeature;
use App\Models\DocumentType;
use App\Services\AI\AiClient;
use App\Services\AI\Data\AiAttachment;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\DocumentTypes\ExtractionSchemaBuilder;

/**
 * Asks the model for the document type's fields, validates the answer
 * against the schema and retries once with the validation errors.
 */
class FieldExtractor
{
    public function __construct(
        private AiClient $ai,
        private ExtractionSchemaBuilder $schemaBuilder,
        private SchemaValidator $validator,
        private ExtractionPrompts $prompts,
    ) {}

    /**
     * @return array<string, array{value: mixed, confidence: string, source_snippet: string|null}>
     *
     * @throws ExtractionException
     */
    public function extract(DocumentType $documentType, AiAttachment $attachment, ?int $userId = null): array
    {
        $output = $this->schemaBuilder->build($documentType);
        $instruction = AiMessage::user($attachment, $this->prompts->extractionInstruction($documentType));

        $response = $this->ai->structured(
            new AiRequest(AiFeature::Extraction, [$instruction], $this->prompts->extractionSystem(), userId: $userId),
            $output,
        );

        $errors = $this->validator->validate($response->json, $output->schema);

        if ($errors === []) {
            /** @var array<string, array{value: mixed, confidence: string, source_snippet: string|null}> */
            return $response->json;
        }

        $repaired = $this->ai->structured(
            new AiRequest(AiFeature::Repair, [
                $instruction,
                AiMessage::assistant($response->text),
                AiMessage::user($this->prompts->repairInstruction($errors)),
            ], $this->prompts->extractionSystem(), userId: $userId),
            $output,
        );

        $remainingErrors = $this->validator->validate($repaired->json, $output->schema);

        if ($remainingErrors !== []) {
            throw ExtractionException::schemaMismatch($remainingErrors);
        }

        /** @var array<string, array{value: mixed, confidence: string, source_snippet: string|null}> */
        return $repaired->json;
    }
}
