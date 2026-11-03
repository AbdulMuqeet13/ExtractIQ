<?php

namespace App\Policies;

use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DocumentTypePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Other workspaces' types respond as missing so their existence never leaks.
     */
    public function update(User $user, DocumentType $documentType): Response
    {
        return $documentType->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, DocumentType $documentType): Response
    {
        if ($documentType->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        if ($documentType->isBuiltin()) {
            return Response::deny('Built-in document types cannot be deleted, but you can edit their fields.');
        }

        return $documentType->documents()->exists()
            ? Response::deny('This document type still has documents. Delete or re-process them first.')
            : Response::allow();
    }
}
