<?php

namespace App\Models;

use App\Enums\FieldDataType;
use Database\Factories\DocumentTypeFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $document_type_id
 * @property string $key
 * @property string $label
 * @property FieldDataType $data_type
 * @property string|null $description
 * @property bool $is_required
 * @property int $position
 * @property list<array{key: string, label: string, data_type: string, description?: string|null}>|null $columns
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'label', 'data_type', 'description', 'is_required', 'position', 'columns'])]
class DocumentTypeField extends Model
{
    /** @use HasFactory<DocumentTypeFieldFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_type' => FieldDataType::class,
            'is_required' => 'boolean',
            'position' => 'integer',
            'columns' => 'array',
        ];
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * @return list<array{key: string, label: string, data_type: FieldDataType, description: string|null}>
     */
    public function tableColumns(): array
    {
        return array_map(fn (array $column): array => [
            'key' => $column['key'],
            'label' => $column['label'],
            'data_type' => FieldDataType::from($column['data_type']),
            'description' => $column['description'] ?? null,
        ], $this->columns ?? []);
    }
}
