<?php

namespace App\Services\DocumentTypes;

use App\Enums\BusinessRule;

final readonly class RuleViolation
{
    /**
     * @param  list<string>  $fieldKeys  Top-level fields to highlight.
     * @param  list<int>  $rowIndexes  Table rows to highlight, if any.
     */
    public function __construct(
        public BusinessRule $rule,
        public string $message,
        public array $fieldKeys,
        public array $rowIndexes = [],
    ) {}

    /**
     * @return array{rule: string, message: string, fields: list<string>, rows: list<int>}
     */
    public function toArray(): array
    {
        return [
            'rule' => $this->rule->value,
            'message' => $this->message,
            'fields' => $this->fieldKeys,
            'rows' => $this->rowIndexes,
        ];
    }
}
