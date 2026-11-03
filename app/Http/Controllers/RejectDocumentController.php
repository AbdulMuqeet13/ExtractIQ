<?php

namespace App\Http\Controllers;

use App\Actions\Documents\RejectDocument;
use App\Models\Document;
use App\Services\Extraction\ReviewQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RejectDocumentController extends Controller
{
    public function __invoke(Request $request, Document $document, RejectDocument $rejectDocument, ReviewQueue $queue): RedirectResponse
    {
        Gate::authorize('review', $document);

        $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            ['reason.required' => 'Tell the uploader why this document was rejected.'],
        );

        $rejectDocument->handle($document, $request->user(), $request->string('reason')->trim()->toString());

        return $this->continueReviewing($queue->nextAfter($document), 'Rejected.');
    }
}
