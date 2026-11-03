<?php

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Queue::fake();
});

function pdfUpload(string $name = 'invoice.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents(base_path('tests/Fixtures/two-page.pdf')));
}

describe('store', function () {
    it('stores each file and queues one extraction per document', function () {
        $user = User::factory()->create();
        $documentType = DocumentType::factory()->for($user)->create();

        $response = $this->actingAs($user)->post(route('documents.store'), [
            'files' => [pdfUpload(), UploadedFile::fake()->image('receipt.png', 600, 900)],
            'document_type_id' => $documentType->id,
        ]);

        $documents = $user->documents()->orderBy('id')->get();
        $response->assertRedirect(route('documents.index', ['batch' => $documents[0]->upload_batch]))
            ->assertInertiaFlash('toast.message', '2 documents uploaded. Extraction has started.');
        expect($documents)->toHaveCount(2)
            ->and($documents->pluck('status')->unique()->all())->toBe([DocumentStatus::Queued])
            ->and($documents->pluck('document_type_id')->unique()->all())->toBe([$documentType->id])
            ->and($documents[0]->mime_type)->toBe('application/pdf')
            ->and($documents[0]->page_count)->toBe(2)
            ->and($documents[1]->mime_type)->toBe('image/png')
            ->and($documents[1]->page_count)->toBe(1)
            ->and($documents[0]->upload_batch)->toBe($documents[1]->upload_batch);
        Storage::disk('local')->assertExists($documents[0]->path);
        expect($documents[0]->path)->toStartWith("documents/{$user->id}/");
        Queue::assertPushed(ProcessDocument::class, 2);
    });

    it('leaves the type empty for auto-detection', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('documents.store'), ['files' => [pdfUpload()]]);

        expect($user->documents()->sole()->document_type_id)->toBeNull();
    });

    it('rejects unsupported file types', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('documents.store'), ['files' => [UploadedFile::fake()->create('notes.txt', 4, 'text/plain')]])
            ->assertSessionHasErrors(['files.0' => 'Only PDF, JPG and PNG files are supported.']);

        expect(Document::query()->count())->toBe(0);
        Queue::assertNothingPushed();
    });

    it('rejects files over the size limit', function () {
        config(['extractiq.uploads.max_file_size_kb' => 100]);

        $this->actingAs(User::factory()->create())
            ->post(route('documents.store'), ['files' => [UploadedFile::fake()->create('scan.pdf', 200, 'application/pdf')]])
            ->assertSessionHasErrors(['files.0' => 'Each file must be 100 KB or smaller.']);
    });

    it('rejects more files than allowed in one upload', function () {
        config(['extractiq.uploads.max_files_per_upload' => 2]);

        $this->actingAs(User::factory()->create())
            ->post(route('documents.store'), ['files' => [pdfUpload('a.pdf'), pdfUpload('b.pdf'), pdfUpload('c.pdf')]])
            ->assertSessionHasErrors(['files' => 'You can upload up to 2 files at a time.']);
    });

    it('rejects another workspace\'s document type', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('documents.store'), ['files' => [pdfUpload()], 'document_type_id' => DocumentType::factory()->create()->id])
            ->assertSessionHasErrors(['document_type_id' => 'Choose one of your document types.']);
    });
});

describe('index', function () {
    it('redirects guests to the login page', function () {
        $this->get(route('documents.index'))->assertRedirect(route('login'));
    });

    it('lists only the user\'s documents with status counts', function () {
        $user = User::factory()->create();
        Document::factory()->for($user)->status(DocumentStatus::NeedsReview)->count(2)->create();
        Document::factory()->for($user)->status(DocumentStatus::Approved)->create();
        Document::factory()->status(DocumentStatus::NeedsReview)->create();

        $this->actingAs($user)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('documents/index')
                ->has('documents.data', 3)
                ->where('counts.all', 3)
                ->where('counts.needs_review', 2)
                ->where('counts.approved', 1)
                ->where('counts.failed', 0));
    });

    it('filters by status and file name', function () {
        $user = User::factory()->create();
        Document::factory()->for($user)->status(DocumentStatus::NeedsReview)->create(['original_name' => 'northwind-invoice.pdf']);
        Document::factory()->for($user)->status(DocumentStatus::NeedsReview)->create(['original_name' => 'receipt.png']);
        Document::factory()->for($user)->status(DocumentStatus::Approved)->create(['original_name' => 'northwind-po.pdf']);

        $this->actingAs($user)
            ->get(route('documents.index', ['status' => 'needs_review', 'search' => 'northwind']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents.data', 1)
                ->where('documents.data.0.original_name', 'northwind-invoice.pdf')
                ->where('filters.status', 'needs_review'));
    });
});

describe('show', function () {
    it('renders the document with its extracted fields', function () {
        $user = User::factory()->create();
        $document = Document::factory()->for($user)->status(DocumentStatus::NeedsReview)->create();
        $document->extractedFields()->create(['key' => 'total', 'label' => 'Total', 'data_type' => 'currency', 'value' => 99.5, 'ai_value' => 99.5, 'confidence' => 'medium']);

        $this->actingAs($user)
            ->get(route('documents.show', $document))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('documents/show')
                ->where('document.status', 'needs_review')
                ->where('document.fields.0.key', 'total')
                ->where('document.fields.0.confidence', 'medium'));
    });

    it('hides other workspaces\' documents', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('documents.show', Document::factory()->create()))
            ->assertNotFound();
    });
});

describe('file', function () {
    it('streams the original file inline', function () {
        $user = User::factory()->create();
        Storage::disk('local')->put('documents/1/a.pdf', '%PDF-1.4 test');
        $document = Document::factory()->for($user)->create(['path' => 'documents/1/a.pdf', 'original_name' => 'Northwind "Q1".pdf']);

        $response = $this->actingAs($user)->get(route('documents.file', $document));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        expect($response->headers->get('Content-Disposition'))->toStartWith('inline;')
            ->and($response->streamedContent())->toBe('%PDF-1.4 test');
    });

    it('hides other workspaces\' files', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('documents.file', Document::factory()->create()))
            ->assertNotFound();
    });
});

describe('reprocess', function () {
    it('queues the document again with a new type', function () {
        $user = User::factory()->create();
        $documentType = DocumentType::factory()->for($user)->create();
        $document = Document::factory()->for($user)->status(DocumentStatus::Failed)->create(['error_message' => 'Unknown type']);

        $this->actingAs($user)
            ->from(route('documents.show', $document))
            ->post(route('documents.reprocess', $document), ['document_type_id' => $documentType->id])
            ->assertRedirect(route('documents.show', $document));

        expect($document->refresh())
            ->status->toBe(DocumentStatus::Queued)
            ->document_type_id->toBe($documentType->id)
            ->error_message->toBeNull();
        Queue::assertPushed(ProcessDocument::class, fn (ProcessDocument $job) => $job->document->is($document));
    });

    it('refuses while the document is still processing', function () {
        $user = User::factory()->create();
        $document = Document::factory()->for($user)->status(DocumentStatus::Processing)->create();

        $this->actingAs($user)
            ->post(route('documents.reprocess', $document))
            ->assertForbidden();

        Queue::assertNothingPushed();
    });

    it('hides other workspaces\' documents', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('documents.reprocess', Document::factory()->status(DocumentStatus::Failed)->create()))
            ->assertNotFound();

        Queue::assertNothingPushed();
    });
});

describe('destroy', function () {
    it('deletes the document and its file', function () {
        $user = User::factory()->create();
        Storage::disk('local')->put('documents/1/a.pdf', 'x');
        $document = Document::factory()->for($user)->create(['path' => 'documents/1/a.pdf']);

        $this->actingAs($user)
            ->delete(route('documents.destroy', $document))
            ->assertRedirect(route('documents.index'));

        $this->assertModelMissing($document);
        Storage::disk('local')->assertMissing('documents/1/a.pdf');
    });

    it('hides other workspaces\' documents', function () {
        $document = Document::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('documents.destroy', $document))
            ->assertNotFound();

        $this->assertModelExists($document);
    });
});
