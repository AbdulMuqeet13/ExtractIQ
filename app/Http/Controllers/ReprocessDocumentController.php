<?php

namespace App\Http\Controllers;

use App\Actions\Documents\ReprocessDocument;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ReprocessDocumentController extends Controller
{
    public function store(Request $request, Document $document, ReprocessDocument $reprocessDocument): RedirectResponse
    {
        Gate::authorize('reprocess', $document);

        $request->validate([
            'document_type_id' => ['nullable', 'integer', Rule::exists('document_types', 'id')->where('user_id', $request->user()->id)],
        ], [
            'document_type_id.exists' => 'Choose one of your document types.',
        ]);

        $reprocessDocument->handle(
            $document,
            $request->filled('document_type_id') ? $request->user()->documentTypes()->find($request->integer('document_type_id')) : null,
        );

        return Inertia::flash('toast', ['type' => 'info', 'message' => 'Processing again. This usually takes under a minute.'])->back();
    }
}
