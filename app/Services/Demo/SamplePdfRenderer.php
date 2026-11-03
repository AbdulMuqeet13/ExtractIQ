<?php

namespace App\Services\Demo;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

/**
 * Renders a sample document to PDF once and caches it on disk. The cache key
 * includes the values, so samples with relative dates re-render each day.
 *
 * @phpstan-import-type Sample from SampleDocuments
 */
class SamplePdfRenderer
{
    /**
     * @param  Sample  $sample
     * @return string Path on the documents disk.
     */
    public function render(array $sample): string
    {
        $disk = Storage::disk((string) config('extractiq.uploads.disk'));
        $hash = substr(md5((string) json_encode([$sample['values'], $sample['render'] ?? []])), 0, 12);
        $path = "samples/{$sample['key']}-{$hash}.pdf";

        if (! $disk->exists($path)) {
            $disk->put($path, $this->pdf($sample));
        }

        return $path;
    }

    /**
     * @param  Sample  $sample
     */
    private function pdf(array $sample): string
    {
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view("samples.{$sample['type']}", [
            'values' => $sample['values'],
            'render' => $sample['render'] ?? [],
        ])->render());

        // Receipts print on a narrow till roll; everything else on A4.
        $dompdf->setPaper($sample['type'] === 'receipt' ? [0, 0, 226, 360] : 'A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
