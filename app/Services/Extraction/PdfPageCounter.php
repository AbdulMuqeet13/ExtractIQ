<?php

namespace App\Services\Extraction;

/**
 * A dependency-free page count for PDFs, good enough to enforce the page
 * limit before paying for an AI call.
 */
class PdfPageCounter
{
    public function count(string $contents): ?int
    {
        // "/Type /Page" objects, excluding the "/Type /Pages" tree nodes.
        $pages = preg_match_all('/\/Type\s*\/Page(?![a-zA-Z])/', $contents);

        if (is_int($pages) && $pages > 0) {
            return $pages;
        }

        // Compressed object streams hide page objects; fall back to /Count.
        preg_match_all('/\/Count\s+(\d+)/', $contents, $matches);
        $counts = array_map('intval', $matches[1]);

        return $counts === [] ? null : max($counts);
    }
}
