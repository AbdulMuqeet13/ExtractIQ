<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

abstract class Controller
{
    /**
     * After a review decision, move straight to the next document waiting
     * for review, or back to the queue when everything is done.
     */
    protected function continueReviewing(?int $nextDocumentId, string $message): RedirectResponse
    {
        if ($nextDocumentId === null) {
            Inertia::flash('toast', ['type' => 'success', 'message' => "{$message} All caught up, nothing left to review."]);

            return to_route('documents.index', ['status' => 'needs_review']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$message} Here's the next one."]);

        return to_route('documents.show', $nextDocumentId);
    }
}
