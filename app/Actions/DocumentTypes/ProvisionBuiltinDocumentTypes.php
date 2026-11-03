<?php

namespace App\Actions\DocumentTypes;

use App\Models\User;
use App\Services\DocumentTypes\BuiltinDocumentTypes;

/**
 * Gives a user their own copy of every built-in document type they do not
 * already have. Safe to run repeatedly.
 */
class ProvisionBuiltinDocumentTypes
{
    public function __construct(
        private BuiltinDocumentTypes $builtins,
        private SaveDocumentType $saveDocumentType,
    ) {}

    public function handle(User $user): void
    {
        $existingKeys = $user->documentTypes()->whereNotNull('builtin_key')->pluck('builtin_key')->all();

        foreach ($this->builtins->definitions() as $definition) {
            if (in_array($definition['builtin_key'], $existingKeys, true)) {
                continue;
            }

            $this->saveDocumentType->handle($user, $definition, builtinKey: $definition['builtin_key']);
        }
    }
}
