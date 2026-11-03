<?php

namespace App\Services\Exports;

use App\Enums\DocumentStatus;
use App\Enums\ExportFormat;
use App\Enums\FieldDataType;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;
use ZipArchive;

/**
 * Writes approved documents of one type to Excel (one sheet per table) or to
 * a zip of CSV files. Scalar and list fields go to the "Documents" sheet; each
 * table field such as line items gets its own sheet keyed by document ID.
 */
class ApprovedDocumentsExport
{
    /**
     * @return Builder<Document>
     */
    public function query(DocumentType $documentType, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): Builder
    {
        return Document::query()
            ->whereBelongsTo($documentType)
            ->where('status', DocumentStatus::Approved)
            ->when($from, fn (Builder $query, CarbonImmutable $from) => $query->where('reviewed_at', '>=', $from->startOfDay()))
            ->when($to, fn (Builder $query, CarbonImmutable $to) => $query->where('reviewed_at', '<=', $to->endOfDay()));
    }

    /**
     * @return array{path: string, filename: string}
     */
    public function write(DocumentType $documentType, ExportFormat $format, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $documentType->loadMissing('fields');
        $sheets = $this->sheets($documentType, $this->query($documentType, $from, $to)
            ->with(['extractedFields', 'reviewer:id,name'])
            ->orderBy('reviewed_at')
            ->orderBy('id')
            ->lazyById(200));

        $basename = Str::slug($documentType->name).'-approved-'.now()->format('Y-m-d');

        return $format === ExportFormat::Xlsx
            ? ['path' => $this->writeXlsx($sheets), 'filename' => "{$basename}.xlsx"]
            : ['path' => $this->writeCsvZip($sheets), 'filename' => "{$basename}.zip"];
    }

    /**
     * @param  LazyCollection<int, Document>  $documents
     * @return array<string, array{header: list<string>, rows: list<list<string|int|float|null>>}>
     */
    private function sheets(DocumentType $documentType, LazyCollection $documents): array
    {
        /** @var Collection<int, DocumentTypeField> $tableFields */
        $tableFields = $documentType->fields->where('data_type', FieldDataType::Table)->values();
        $scalarFields = $documentType->fields->where('data_type', '!=', FieldDataType::Table)->values();

        /** @var array<string, list<string>> $headers */
        $headers = ['Documents' => [
            'Document ID', 'File name', 'Approved at', 'Approved by',
            ...$scalarFields->map(fn (DocumentTypeField $field): string => $field->label)->values()->all(),
        ]];

        /** @var list<string> $tableSheetNames */
        $tableSheetNames = [];

        foreach ($tableFields as $tableField) {
            $name = $this->sheetName($tableField->label, $headers);
            $tableSheetNames[] = $name;
            $headers[$name] = ['Document ID', 'File name', 'Line', ...array_column($tableField->tableColumns(), 'label')];
        }

        /** @var array<string, list<list<string|int|float|null>>> $rows */
        $rows = array_fill_keys(array_keys($headers), []);

        foreach ($documents as $document) {
            $values = $document->extractedFields->pluck('value', 'key');

            $rows['Documents'][] = [
                $document->id,
                $this->safe($document->original_name),
                $document->reviewed_at?->toDateTimeString(),
                $this->safe($document->reviewer?->name),
                ...$scalarFields->map(fn (DocumentTypeField $field): string|int|float|null => $this->cell($values[$field->key] ?? null))->values()->all(),
            ];

            foreach ($tableFields as $index => $tableField) {
                $tableRows = $values[$tableField->key] ?? [];

                foreach (is_array($tableRows) ? array_values($tableRows) : [] as $line => $row) {
                    $rows[$tableSheetNames[$index]][] = [
                        $document->id,
                        $this->safe($document->original_name),
                        $line + 1,
                        ...array_map(fn (array $column): string|int|float|null => $this->cell(is_array($row) ? ($row[$column['key']] ?? null) : null), $tableField->tableColumns()),
                    ];
                }
            }
        }

        $sheets = [];

        foreach ($headers as $name => $header) {
            $sheets[$name] = ['header' => $header, 'rows' => $rows[$name]];
        }

        return $sheets;
    }

    /**
     * @param  array<string, array{header: list<string>, rows: list<list<string|int|float|null>>}>  $sheets
     */
    private function writeXlsx(array $sheets): string
    {
        $path = $this->temporaryPath('xlsx');
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $headerStyle = (new Style)->withFontBold(true);

        foreach (array_keys($sheets) as $position => $name) {
            $sheet = $position === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($name);
            $writer->addRow(Row::fromValuesWithStyle($sheets[$name]['header'], $headerStyle));

            foreach ($sheets[$name]['rows'] as $row) {
                $writer->addRow(Row::fromValues($row));
            }
        }

        $writer->close();

        return $path;
    }

    /**
     * @param  array<string, array{header: list<string>, rows: list<list<string|int|float|null>>}>  $sheets
     */
    private function writeCsvZip(array $sheets): string
    {
        $zipPath = $this->temporaryPath('zip');
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the export archive.');
        }

        $csvPaths = [];

        foreach ($sheets as $name => $sheet) {
            $csvPath = $csvPaths[] = $this->temporaryPath('csv');
            $writer = new CsvWriter;
            $writer->openToFile($csvPath);
            $writer->addRow(Row::fromValues($sheet['header']));

            foreach ($sheet['rows'] as $row) {
                $writer->addRow(Row::fromValues($row));
            }

            $writer->close();
            $zip->addFile($csvPath, Str::slug($name, '_').'.csv');
        }

        $zip->close();

        foreach ($csvPaths as $csvPath) {
            @unlink($csvPath);
        }

        return $zipPath;
    }

    private function cell(mixed $value): string|int|float|null
    {
        return match (true) {
            $value === null => null,
            is_int($value), is_float($value) => $value,
            is_array($value) => $this->safe(implode('; ', array_map(fn (mixed $item): string => is_scalar($item) ? (string) $item : '', $value))),
            default => $this->safe(is_scalar($value) ? (string) $value : null),
        };
    }

    /**
     * Neutralise spreadsheet formula injection: a cell that starts with = + -
     *
     * @ or a control character is prefixed with an apostrophe.
     */
    private function safe(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'{$value}" : $value;
    }

    /**
     * Excel sheet names are limited to 31 characters, must avoid []:*?/\ and
     * must be unique.
     *
     * @param  array<string, mixed>  $existing
     */
    private function sheetName(string $label, array $existing): string
    {
        $base = Str::limit((string) preg_replace('/[\[\]:*?\/\\\\]/', ' ', $label), 28, '');
        $name = $base;
        $suffix = 2;

        while (isset($existing[$name])) {
            $name = "{$base} {$suffix}";
            $suffix++;
        }

        return $name;
    }

    private function temporaryPath(string $extension): string
    {
        $directory = storage_path('app/private/exports');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        return $directory.'/'.Str::uuid().'.'.$extension;
    }
}
