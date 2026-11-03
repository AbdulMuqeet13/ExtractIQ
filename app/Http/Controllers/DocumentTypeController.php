<?php

namespace App\Http\Controllers;

use App\Actions\DocumentTypes\SaveDocumentType;
use App\Enums\BusinessRule;
use App\Enums\FieldDataType;
use App\Http\Requests\SaveDocumentTypeRequest;
use App\Http\Resources\DocumentTypeResource;
use App\Models\DocumentType;
use App\Services\DocumentTypes\ExtractionSchemaBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DocumentTypeController extends Controller
{
    public function index(Request $request): Response
    {
        $documentTypes = $request->user()->documentTypes()
            ->withCount('fields')
            ->orderByRaw('builtin_key is null')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return Inertia::render('document-types/index', [
            'documentTypes' => DocumentTypeResource::collection($documentTypes),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('document-types/edit', [
            'documentType' => null,
            'schemaPreview' => null,
            'webhook' => null,
            ...$this->builderOptions(),
        ]);
    }

    public function store(SaveDocumentTypeRequest $request, SaveDocumentType $saveDocumentType): RedirectResponse
    {
        $documentType = $saveDocumentType->handle($request->user(), $request->documentTypeAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$documentType->name} created."]);

        return to_route('document-types.edit', $documentType);
    }

    public function edit(Request $request, DocumentType $documentType, ExtractionSchemaBuilder $schemaBuilder): Response
    {
        Gate::authorize('update', $documentType);

        $documentType->load('fields');

        return Inertia::render('document-types/edit', [
            'documentType' => new DocumentTypeResource($documentType),
            'schemaPreview' => $schemaBuilder->build($documentType)->schema,
            'webhook' => [
                'enabled' => $documentType->webhook_enabled,
                'url' => $documentType->webhook_url,
                'secret' => $documentType->webhook_secret,
                'inbox_url' => route('webhook-inbox.receive', $request->user()->webhookInboxToken()),
            ],
            ...$this->builderOptions(),
        ]);
    }

    public function update(SaveDocumentTypeRequest $request, DocumentType $documentType, SaveDocumentType $saveDocumentType): RedirectResponse
    {
        $saveDocumentType->handle($request->user(), $request->documentTypeAttributes(), $documentType);

        return Inertia::flash('toast', ['type' => 'success', 'message' => 'Changes saved.'])->back();
    }

    public function destroy(DocumentType $documentType): RedirectResponse
    {
        Gate::authorize('delete', $documentType);

        $documentType->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$documentType->name} deleted."]);

        return to_route('document-types.index');
    }

    /**
     * Choices the form builder offers for field types and business rules.
     *
     * @return array<string, mixed>
     */
    private function builderOptions(): array
    {
        return [
            'dataTypes' => array_map(fn (FieldDataType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'description' => $type->description(),
            ], FieldDataType::cases()),
            'columnDataTypes' => array_map(fn (FieldDataType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ], FieldDataType::columnTypes()),
            'businessRules' => array_map(fn (BusinessRule $rule): array => [
                'value' => $rule->value,
                'label' => $rule->label(),
                'description' => $rule->description(),
                'parameters' => collect($rule->parameters())->map(fn (array $parameter, string $key): array => [
                    'key' => $key,
                    'label' => $parameter['label'],
                    'kind' => $parameter['kind'],
                    'accepts' => array_column($parameter['accepts'], 'value'),
                    'table' => $parameter['table'] ?? null,
                ])->values()->all(),
            ], BusinessRule::cases()),
        ];
    }
}
