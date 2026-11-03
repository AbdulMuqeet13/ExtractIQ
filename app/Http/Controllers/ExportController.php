<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\ExportFormat;
use App\Models\DocumentType;
use App\Services\Exports\ApprovedDocumentsExport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function index(Request $request): Response
    {
        $documentTypes = $request->user()->documentTypes()
            ->withCount(['documents as approved_count' => fn ($query) => $query->where('status', DocumentStatus::Approved)])
            ->orderByRaw('builtin_key is null')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('exports/index', [
            'documentTypes' => $documentTypes->map(fn (DocumentType $documentType): array => [
                'id' => $documentType->id,
                'name' => $documentType->name,
                'approved_count' => (int) $documentType->getAttribute('approved_count'),
            ]),
        ]);
    }

    public function download(Request $request, ApprovedDocumentsExport $export): BinaryFileResponse
    {
        $request->validate([
            'document_type' => ['required', 'integer', Rule::exists('document_types', 'id')->where('user_id', $request->user()->id)],
            'format' => ['required', Rule::enum(ExportFormat::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        /** @var DocumentType $documentType */
        $documentType = $request->user()->documentTypes()->findOrFail($request->integer('document_type'));

        ['path' => $path, 'filename' => $filename] = $export->write(
            $documentType,
            ExportFormat::from($request->string('format')->toString()),
            $request->filled('from') ? CarbonImmutable::parse($request->string('from')->toString()) : null,
            $request->filled('to') ? CarbonImmutable::parse($request->string('to')->toString()) : null,
        );

        return response()->download($path, $filename)->deleteFileAfterSend();
    }
}
