<?php

namespace Database\Factories;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'document_type_id' => null,
            'upload_batch' => null,
            'was_auto_detected' => false,
            'classification_confidence' => null,
            'original_name' => fake()->slug(3).'.pdf',
            'disk' => 'local',
            'path' => 'documents/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(20_000, 900_000),
            'page_count' => 1,
            'status' => DocumentStatus::Queued,
            'validation_issues' => null,
            'error_message' => null,
            'is_sample' => false,
        ];
    }

    public function status(DocumentStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'processed_at' => $status->isInFlight() ? null : now(),
        ]);
    }
}
