<?php

namespace App\Services\AI\Data;

use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * A document or image sent to a vision-capable model.
 */
final readonly class AiAttachment
{
    private const array SUPPORTED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public function __construct(
        public string $mimeType,
        public string $base64Data,
        public string $filename,
    ) {
        if (! in_array($mimeType, self::SUPPORTED_MIME_TYPES, true)) {
            throw new InvalidArgumentException("Unsupported attachment type [{$mimeType}].");
        }
    }

    public static function fromContents(string $contents, string $mimeType, string $filename): self
    {
        return new self($mimeType, base64_encode($contents), $filename);
    }

    public static function fromStorage(string $disk, string $path, ?string $filename = null): self
    {
        $storage = Storage::disk($disk);

        return self::fromContents(
            (string) $storage->get($path),
            (string) $storage->mimeType($path),
            $filename ?? basename($path),
        );
    }

    public function isPdf(): bool
    {
        return $this->mimeType === 'application/pdf';
    }

    public function dataUri(): string
    {
        return "data:{$this->mimeType};base64,{$this->base64Data}";
    }
}
