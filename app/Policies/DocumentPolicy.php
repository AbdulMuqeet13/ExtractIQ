<?php

namespace App\Policies;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DocumentPolicy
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
     * Other workspaces' documents respond as missing so their existence never leaks.
     */
    public function view(User $user, Document $document): Response
    {
        return $document->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Document $document): Response
    {
        return $this->view($user, $document);
    }

    public function reprocess(User $user, Document $document): Response
    {
        if ($document->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $document->status->isInFlight()
            ? Response::deny('This document is already being processed.')
            : Response::allow();
    }

    public function review(User $user, Document $document): Response
    {
        if ($document->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $document->status === DocumentStatus::NeedsReview
            ? Response::allow()
            : Response::deny('This document is not waiting for review.');
    }

    public function reopen(User $user, Document $document): Response
    {
        if ($document->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return in_array($document->status, [DocumentStatus::Approved, DocumentStatus::Rejected], true)
            ? Response::allow()
            : Response::deny('Only approved or rejected documents can be reopened.');
    }

    public function delete(User $user, Document $document): Response
    {
        return $this->view($user, $document);
    }
}
