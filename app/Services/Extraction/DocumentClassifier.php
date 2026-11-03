<?php

namespace App\Services\Extraction;

use App\Enums\AiFeature;
use App\Enums\Confidence;
use App\Models\Document;
use App\Models\DocumentType;
use App\Services\AI\AiClient;
use App\Services\AI\Data\AiAttachment;
use App\Services\AI\Data\AiMessage;
use App\Services\AI\Data\AiRequest;
use App\Services\AI\Data\StructuredOutput;

/**
 * Picks the most likely document type when the uploader chose "Auto-detect".
 */
class DocumentClassifier
{
    public function __construct(
        private AiClient $ai,
        private ExtractionPrompts $prompts,
    ) {}

    /**
     * @return array{document_type: DocumentType, confidence: Confidence}
     *
     * @throws ExtractionException when no type fits
     */
    public function classify(Document $document, AiAttachment $attachment): array
    {
        $documentTypes = $document->user->documentTypes()->with('fields')->orderBy('id')->get();

        $response = $this->ai->structured(
            new AiRequest(
                AiFeature::Classification,
                [AiMessage::user($attachment, $this->prompts->classificationInstruction($documentTypes))],
                system: $this->prompts->classificationSystem(),
                maxTokens: 1000,
                userId: $document->user_id,
            ),
            new StructuredOutput('classify_document', [
                'type' => 'object',
                'properties' => [
                    'document_type' => ['type' => 'string', 'enum' => [...$documentTypes->pluck('slug')->all(), 'unknown']],
                    'confidence' => ['type' => 'string', 'enum' => array_column(Confidence::cases(), 'value')],
                    'reason' => ['type' => 'string', 'description' => 'One short sentence explaining the choice.'],
                ],
                'required' => ['document_type', 'confidence', 'reason'],
                'additionalProperties' => false,
            ]),
        );

        $slug = $response->json['document_type'] ?? 'unknown';
        $documentType = $documentTypes->firstWhere('slug', $slug);

        if ($documentType === null) {
            throw ExtractionException::unrecognisedDocument((string) ($response->json['reason'] ?? 'no reason given'));
        }

        return [
            'document_type' => $documentType,
            'confidence' => Confidence::tryFrom((string) ($response->json['confidence'] ?? '')) ?? Confidence::Low,
        ];
    }
}
