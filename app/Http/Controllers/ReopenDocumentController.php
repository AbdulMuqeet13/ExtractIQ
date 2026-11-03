<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ReopenDocumentController extends Controller
{
    public function __invoke(Document $document): RedirectResponse
    {
        Gate::authorize('reopen', $document);

        $document->forceFill([
            'status' => DocumentStatus::NeedsReview,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'rejection_reason' => null,
        ])->save();

        return Inertia::flash('toast', ['type' => 'info', 'message' => 'Back in the review queue.'])->back();
    }
}
