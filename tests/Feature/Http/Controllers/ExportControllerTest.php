<?php

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Reader\XLSX\Reader;

/**
 * @return array<string, list<list<mixed>>> Rows keyed by sheet name.
 */
function readWorkbook(string $path): array
{
    $reader = new Reader;
    $reader->open($path);
    $sheets = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $sheets[$sheet->getName()][] = $row->toArray();
        }
    }

    $reader->close();

    return $sheets;
}

function approve(Document $document): Document
{
    $document->forceFill(['status' => DocumentStatus::Approved, 'reviewed_by' => $document->user_id, 'reviewed_at' => now()])->save();

    return $document;
}

it('exports approved documents to a workbook with a line items sheet', function () {
    $user = User::factory()->create(['name' => 'Rowan Ellery']);
    $document = approve(reviewableInvoice($user, ['supplier_name' => '=HYPERLINK("http://evil.test")']));
    reviewableInvoice($user);

    $response = $this->actingAs($user)->get(route('exports.download', ['document_type' => $document->document_type_id, 'format' => 'xlsx']));

    $response->assertOk()->assertDownload('invoice-approved-'.now()->format('Y-m-d').'.xlsx');
    $sheets = readWorkbook($response->baseResponse->getFile()->getPathname());
    expect(array_keys($sheets))->toBe(['Documents', 'Line items'])
        ->and($sheets['Documents'])->toHaveCount(2)
        ->and(array_slice($sheets['Documents'][0], 0, 5))->toBe(['Document ID', 'File name', 'Approved at', 'Approved by', 'Supplier'])
        ->and($sheets['Documents'][1][0])->toBe($document->id)
        ->and($sheets['Documents'][1][3])->toBe('Rowan Ellery')
        ->and($sheets['Documents'][1][4])->toBe('\'=HYPERLINK("http://evil.test")')
        ->and($sheets['Line items'])->toHaveCount(3)
        ->and($sheets['Line items'][0])->toBe(['Document ID', 'File name', 'Line', 'Description', 'Qty', 'Unit price', 'Amount'])
        ->and($sheets['Line items'][1])->toBe([$document->id, $document->original_name, 1, 'Pallet racking', 4, 212.5, 850]);
});

it('exports a zip of csv files', function () {
    $document = approve(reviewableInvoice());

    $response = $this->actingAs($document->user)->get(route('exports.download', ['document_type' => $document->document_type_id, 'format' => 'csv']));

    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    expect([$zip->getNameIndex(0), $zip->getNameIndex(1)])->toBe(['documents.csv', 'line_items.csv'])
        ->and($zip->getFromName('line_items.csv'))->toContain('"Pallet racking"');
    $zip->close();
});

it('filters by approval date', function () {
    $user = User::factory()->create();
    $old = approve(reviewableInvoice($user));
    $old->forceFill(['reviewed_at' => now()->subMonth()])->save();
    approve(reviewableInvoice($user));

    $response = $this->actingAs($user)->get(route('exports.download', [
        'document_type' => $old->document_type_id,
        'format' => 'xlsx',
        'from' => now()->subWeek()->toDateString(),
    ]));

    expect(readWorkbook($response->baseResponse->getFile()->getPathname())['Documents'])->toHaveCount(2);
});

it('rejects another workspace\'s document type', function () {
    $document = approve(reviewableInvoice());

    $this->actingAs(User::factory()->create())
        ->get(route('exports.download', ['document_type' => $document->document_type_id, 'format' => 'xlsx']))
        ->assertSessionHasErrors('document_type');
});

it('lists document types with their approved counts', function () {
    $user = User::factory()->create();
    approve(reviewableInvoice($user));

    $this->actingAs($user)
        ->get(route('exports.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('exports/index')
            ->has('documentTypes', 3)
            ->where('documentTypes', fn ($documentTypes) => collect($documentTypes)->firstWhere('name', 'Invoice')['approved_count'] === 1
                && collect($documentTypes)->firstWhere('name', 'Receipt')['approved_count'] === 0));
});
