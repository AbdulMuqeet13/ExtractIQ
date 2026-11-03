<?php

namespace App\Services\Extraction;

/**
 * Checks model output against the subset of JSON Schema produced by
 * ExtractionSchemaBuilder (object, array, string, number, null, enum, anyOf).
 * Providers enforce schemas with varying strictness, so output is always
 * re-validated before it is trusted.
 */
class SchemaValidator
{
    /**
     * @param  array<string, mixed>  $schema
     * @return list<string> Human-readable problems; empty when valid.
     */
    public function validate(mixed $data, array $schema, string $path = 'root'): array
    {
        if (isset($schema['anyOf']) && is_array($schema['anyOf'])) {
            foreach ($schema['anyOf'] as $option) {
                if ($this->validate($data, $option, $path) === []) {
                    return [];
                }
            }

            return ["{$path} does not match any allowed type"];
        }

        if (isset($schema['enum']) && is_array($schema['enum']) && ! in_array($data, $schema['enum'], true)) {
            return ["{$path} must be one of: ".implode(', ', array_map('strval', $schema['enum']))];
        }

        return match ($schema['type'] ?? null) {
            'object' => $this->validateObject($data, $schema, $path),
            'array' => $this->validateArray($data, $schema, $path),
            'string' => is_string($data) ? [] : ["{$path} must be a string"],
            'number' => is_int($data) || is_float($data) ? [] : ["{$path} must be a number"],
            'integer' => is_int($data) ? [] : ["{$path} must be an integer"],
            'boolean' => is_bool($data) ? [] : ["{$path} must be true or false"],
            'null' => $data === null ? [] : ["{$path} must be null"],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    private function validateObject(mixed $data, array $schema, string $path): array
    {
        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            return ["{$path} must be an object"];
        }

        $errors = [];
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];

        foreach ($schema['required'] ?? [] as $required) {
            if (! array_key_exists($required, $data)) {
                $errors[] = "{$path}.{$required} is missing";
            }
        }

        foreach ($data as $key => $value) {
            if (! isset($properties[$key])) {
                if (($schema['additionalProperties'] ?? true) === false) {
                    $errors[] = "{$path}.{$key} is not an allowed property";
                }

                continue;
            }

            array_push($errors, ...$this->validate($value, $properties[$key], "{$path}.{$key}"));
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    private function validateArray(mixed $data, array $schema, string $path): array
    {
        if (! is_array($data) || ! array_is_list($data)) {
            return ["{$path} must be an array"];
        }

        $errors = [];

        foreach ($data as $index => $item) {
            array_push($errors, ...$this->validate($item, $schema['items'] ?? [], "{$path}[{$index}]"));
        }

        return $errors;
    }
}
