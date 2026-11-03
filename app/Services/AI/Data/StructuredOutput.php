<?php

namespace App\Services\AI\Data;

/**
 * A JSON Schema the model's answer must follow.
 *
 * Every object in the schema must declare "additionalProperties": false and
 * list all of its properties as required, which both providers need for
 * strict schema enforcement.
 */
final readonly class StructuredOutput
{
    /**
     * @param  array<string, mixed>  $schema
     */
    public function __construct(
        public string $name,
        public array $schema,
    ) {}
}
