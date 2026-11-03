<?php

namespace App\Http\Controllers;

use App\Actions\Documents\UpdateExtractedFields;
use App\Http\Requests\ReviewDocumentRequest;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DocumentFieldsController extends Controller
{
    public function __invoke(ReviewDocumentRequest $request, Document $document, UpdateExtractedFields $updateExtractedFields): RedirectResponse
    {
        $updateExtractedFields->handle($document, $request->edits());

        return Inertia::flash('toast', ['type' => 'success', 'message' => 'Changes saved.'])->back();
    }
}
