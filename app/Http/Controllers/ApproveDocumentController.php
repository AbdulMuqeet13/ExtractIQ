<?php

namespace App\Http\Controllers;

use App\Actions\Documents\ApproveDocument;
use App\Http\Requests\ReviewDocumentRequest;
use App\Models\Document;
use App\Services\Extraction\ReviewQueue;
use Illuminate\Http\RedirectResponse;

class ApproveDocumentController extends Controller
{
    public function __invoke(ReviewDocumentRequest $request, Document $document, ApproveDocument $approveDocument, ReviewQueue $queue): RedirectResponse
    {
        $approveDocument->handle($document, $request->user(), $request->edits(), $request->boolean('acknowledge_issues'));

        return $this->continueReviewing($queue->nextAfter($document), 'Approved.');
    }
}
