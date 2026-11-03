<?php

namespace App\Services\AI\Data;

final readonly class AiMessage
{
    /**
     * @param  'user'|'assistant'  $role
     * @param  list<string|AiAttachment>  $parts
     */
    public function __construct(
        public string $role,
        public array $parts,
    ) {}

    public static function user(string|AiAttachment ...$parts): self
    {
        return new self('user', array_values($parts));
    }

    public static function assistant(string $text): self
    {
        return new self('assistant', [$text]);
    }

    /**
     * Rough character count used by the fake driver to simulate token usage.
     */
    public function textLength(): int
    {
        return array_sum(array_map(
            fn (string|AiAttachment $part): int => is_string($part) ? mb_strlen($part) : 2000,
            $this->parts,
        ));
    }
}
