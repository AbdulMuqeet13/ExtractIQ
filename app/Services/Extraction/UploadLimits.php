<?php

namespace App\Services\Extraction;

use App\Models\User;

/**
 * Upload limits as the user actually experiences them, combining the app's
 * configuration with PHP's own upload settings.
 */
class UploadLimits
{
    public function maxFileSizeKilobytes(): int
    {
        return min(
            (int) config('extractiq.uploads.max_file_size_kb'),
            config('demo.enabled') ? (int) config('demo.max_file_size_kb') : PHP_INT_MAX,
            $this->iniKilobytes((string) ini_get('upload_max_filesize')),
            $this->iniKilobytes((string) ini_get('post_max_size')),
        );
    }

    public function maxFilesPerUpload(): int
    {
        return (int) config('extractiq.uploads.max_files_per_upload');
    }

    /**
     * Documents a user may still upload, or null when there is no cap.
     */
    public function remainingDocumentsFor(User $user): ?int
    {
        if (! config('demo.enabled')) {
            return null;
        }

        return max(0, (int) config('demo.max_documents_per_user') - $user->documents()->count());
    }

    /**
     * @return list<string>
     */
    public function extensions(): array
    {
        return config('extractiq.uploads.mimes');
    }

    /**
     * @return array{maxFileSizeKb: int, maxFiles: int, extensions: list<string>, remainingDocuments: int|null}
     */
    public function toArray(User $user): array
    {
        $remaining = $this->remainingDocumentsFor($user);

        return [
            'maxFileSizeKb' => $this->maxFileSizeKilobytes(),
            'maxFiles' => $remaining === null ? $this->maxFilesPerUpload() : max(0, min($this->maxFilesPerUpload(), $remaining)),
            'extensions' => $this->extensions(),
            'remainingDocuments' => $remaining,
        ];
    }

    private function iniKilobytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 * 1024,
            'm' => $number * 1024,
            'k' => $number,
            default => $number / 1024,
        };
    }
}
