<?php

namespace App\Models;

use App\Enums\Confidence;
use App\Enums\FieldDataType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A value extracted from a document. The label, type and columns are a
 * snapshot of the document type field at extraction time, so later edits to
 * the document type never change what reviewers already saw.
 *
 * @property int $id
 * @property int $document_id
 * @property int|null $document_type_field_id
 * @property string $key
 * @property string $label
 * @property FieldDataType $data_type
 * @property int $position
 * @property list<array{key: string, label: string, data_type: string, description?: string|null}>|null $columns
 * @property mixed $ai_value
 * @property mixed $value
 * @property Confidence|null $confidence
 * @property string|null $source_snippet
 * @property list<string>|null $issues
 * @property bool $was_edited
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'document_type_field_id',
    'key',
    'label',
    'data_type',
    'position',
    'columns',
    'ai_value',
    'value',
    'confidence',
    'source_snippet',
    'issues',
    'was_edited',
])]
class ExtractedField extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_type' => FieldDataType::class,
            'confidence' => Confidence::class,
            'columns' => 'array',
            'ai_value' => 'json',
            'value' => 'json',
            'issues' => 'array',
            'was_edited' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
