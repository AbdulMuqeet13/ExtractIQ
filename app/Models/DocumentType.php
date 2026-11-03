<?php

namespace App\Models;

use App\Enums\BusinessRule;
use Database\Factories\DocumentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $builtin_key
 * @property int $minutes_per_document
 * @property list<array{rule: string, fields: array<string, string>}>|null $business_rules
 * @property bool $webhook_enabled
 * @property string|null $webhook_url
 * @property string|null $webhook_secret
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, DocumentTypeField> $fields
 */
#[Fillable(['name', 'slug', 'description', 'builtin_key', 'minutes_per_document', 'business_rules', 'webhook_enabled', 'webhook_url', 'webhook_secret'])]
#[Hidden(['webhook_secret'])]
class DocumentType extends Model
{
    /** @use HasFactory<DocumentTypeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_rules' => 'array',
            'minutes_per_document' => 'integer',
            'webhook_enabled' => 'boolean',
            'webhook_secret' => 'encrypted',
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
     * @return HasMany<DocumentTypeField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(DocumentTypeField::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasMany<WebhookDelivery, $this>
     */
    public function webhookDeliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function sendsWebhooks(): bool
    {
        return $this->webhook_enabled && filled($this->webhook_url) && filled($this->webhook_secret);
    }

    public function isBuiltin(): bool
    {
        return $this->builtin_key !== null;
    }

    /**
     * Configured business rules with their resolved rule enum, skipping any
     * rule this version of the app no longer knows.
     *
     * @return list<array{rule: BusinessRule, fields: array<string, string>}>
     */
    public function configuredRules(): array
    {
        $rules = [];

        foreach ($this->business_rules ?? [] as $configuredRule) {
            $rule = BusinessRule::tryFrom($configuredRule['rule']);

            if ($rule !== null) {
                $rules[] = ['rule' => $rule, 'fields' => $configuredRule['fields']];
            }
        }

        return $rules;
    }
}
