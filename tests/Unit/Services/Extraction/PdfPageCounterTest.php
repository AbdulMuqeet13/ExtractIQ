<?php

use App\Services\Extraction\PdfPageCounter;

it('counts page objects without counting the page tree', function () {
    expect((new PdfPageCounter)->count((string) file_get_contents(__DIR__.'/../../../Fixtures/two-page.pdf')))->toBe(2);
});

it('falls back to the page tree count when page objects are compressed', function () {
    expect((new PdfPageCounter)->count('%PDF-1.7 << /Type /Pages /Count 14 >> << /Count 3 >>'))->toBe(14);
});

it('returns null when the page count cannot be determined', function () {
    expect((new PdfPageCounter)->count('%PDF-1.7 compressed'))->toBeNull();
});
