<?php

namespace App\Services\Extraction;

use RuntimeException;

/**
 * The pipeline could not produce usable data for a document.
 */
class ExtractionException extends RuntimeException
{
    public function __construct(string $message, private readonly string $userMessage)
    {
        parent::__construct($message);
    }

    public static function unrecognisedDocument(string $reason): self
    {
        return new self(
            "Classification returned unknown: {$reason}",
            'We could not tell what kind of document this is. Choose a document type and process it again.',
        );
    }

    /**
     * @param  list<string>  $errors
     */
    public static function schemaMismatch(array $errors): self
    {
        return new self(
            'Extraction output did not match the schema after one repair attempt: '.implode('; ', array_slice($errors, 0, 10)),
            'The AI answer did not match this document type after a retry. Try processing it again.',
        );
    }

    public static function tooManyPages(int $pages, int $limit): self
    {
        return new self(
            "Document has {$pages} pages; the limit is {$limit}.",
            "This document has {$pages} pages. Documents can have at most {$limit} pages.",
        );
    }

    public function userMessage(): string
    {
        return $this->userMessage;
    }
}
