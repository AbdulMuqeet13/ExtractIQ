<?php

namespace App\Models;

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Enums\AiProvider;
use Database\Factories\AiUsageLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property AiFeature $feature
 * @property AiProvider $provider
 * @property string $model
 * @property int $input_tokens
 * @property int $output_tokens
 * @property string $estimated_cost
 * @property int $duration_ms
 * @property AiCallStatus $status
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'feature',
    'provider',
    'model',
    'input_tokens',
    'output_tokens',
    'estimated_cost',
    'duration_ms',
    'status',
    'error_message',
])]
class AiUsageLog extends Model
{
    /** @use HasFactory<AiUsageLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'feature' => AiFeature::class,
            'provider' => AiProvider::class,
            'status' => AiCallStatus::class,
            'estimated_cost' => 'decimal:6',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
