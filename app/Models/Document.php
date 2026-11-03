<?php

namespace App\Models;

use App\Enums\Confidence;
use App\Enums\DocumentStatus;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $document_type_id
 * @property string|null $upload_batch
 * @property bool $was_auto_detected
 * @property Confidence|null $classification_confidence
 * @property string $original_name
 * @property string $disk
 * @property string $path
 * @property string $mime_type
 * @property int $size_bytes
 * @property int|null $page_count
 * @property DocumentStatus $status
 * @property list<array{type: string, message: string, fields: list<string>, rows: list<int>}>|null $validation_issues
 * @property string|null $error_message
 * @property int $attempts
 * @property Carbon|null $processing_started_at
 * @property Carbon|null $processed_at
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $rejection_reason
 * @property bool $is_sample
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DocumentType|null $documentType
 * @property-read Collection<int, ExtractedField> $extractedFields
 */
#[Fillable([
    'document_type_id',
    'upload_batch',
    'was_auto_detected',
    'classification_confidence',
    'original_name',
    'disk',
    'path',
    'mime_type',
    'size_bytes',
    'page_count',
    'status',
    'validation_issues',
    'error_message',
    'processing_started_at',
    'processed_at',
    'is_sample',
])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'classification_confidence' => Confidence::class,
            'was_auto_detected' => 'boolean',
            'is_sample' => 'boolean',
            'validation_issues' => 'array',
            'size_bytes' => 'integer',
            'page_count' => 'integer',
            'attempts' => 'integer',
            'processing_started_at' => 'datetime',
            'processed_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<ExtractedField, $this>
     */
    public function extractedFields(): HasMany
    {
        return $this->hasMany(ExtractedField::class)->orderBy('position')->orderBy('id');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }
}
