<?php

namespace App\Http\Controllers;

use App\Actions\Documents\UploadDocuments;
use App\Enums\DocumentStatus;
use App\Http\Requests\StoreDocumentsRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use App\Services\Extraction\ReviewQueue;
use App\Services\Extraction\UploadLimits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = DocumentStatus::tryFrom($request->string('status')->toString());
        $search = $request->string('search')->trim()->toString();
        $batch = $request->string('batch')->toString();
        $documentTypeId = $request->integer('type') ?: null;

        $documents = $user->documents()
            ->with('documentType:id,name')
            ->when($status, fn (Builder $query, DocumentStatus $status) => $query->where('status', $status))
            ->when($documentTypeId, fn (Builder $query, int $id) => $query->where('document_type_id', $id))
            ->when($search !== '', fn (Builder $query) => $query->where('original_name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when(Str::isUuid($batch), fn (Builder $query) => $query->where('upload_batch', $batch))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $counts = $user->documents()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return Inertia::render('documents/index', [
            'documents' => DocumentResource::collection($documents),
            'counts' => [
                'all' => (int) $counts->sum(),
                ...collect(DocumentStatus::cases())->mapWithKeys(fn (DocumentStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)]),
            ],
            'documentTypes' => $user->documentTypes()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'status' => $status?->value,
                'type' => $documentTypeId,
                'search' => $search,
                'batch' => Str::isUuid($batch) ? $batch : null,
            ],
        ]);
    }

    public function create(Request $request, UploadLimits $limits): Response
    {
        return Inertia::render('documents/upload', [
            'documentTypes' => $request->user()->documentTypes()->orderByRaw('builtin_key is null')->orderBy('name')->get(['id', 'name', 'description']),
            'limits' => $limits->toArray($request->user()),
        ]);
    }

    public function store(StoreDocumentsRequest $request, UploadDocuments $uploadDocuments): RedirectResponse
    {
        $files = $request->uploadedFiles();
        $batch = $uploadDocuments->handle($request->user(), $files, $request->documentType());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => count($files) === 1 ? 'Document uploaded. Extraction has started.' : count($files).' documents uploaded. Extraction has started.',
        ]);

        return to_route('documents.index', ['batch' => $batch]);
    }

    public function show(Document $document, ReviewQueue $queue): Response
    {
        Gate::authorize('view', $document);

        $document->load(['documentType:id,name,business_rules', 'extractedFields', 'reviewer:id,name']);

        return Inertia::render('documents/show', [
            'document' => new DocumentResource($document),
            'businessRules' => $document->documentType->business_rules ?? [],
            'requiredKeys' => $document->documentType?->fields()->where('is_required', true)->pluck('key') ?? [],
            'reviewer' => $document->reviewer?->name,
            'queue' => $queue->around($document),
            'documentTypes' => $document->user->documentTypes()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function destroy(Document $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        Storage::disk($document->disk)->delete($document->path);
        $document->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$document->original_name} deleted."]);

        return to_route('documents.index');
    }
}
