<?php

namespace Database\Factories;

use App\Enums\FieldDataType;
use App\Models\DocumentType;
use App\Models\DocumentTypeField;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DocumentTypeField>
 */
class DocumentTypeFieldFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = Str::title(fake()->unique()->word().' '.fake()->word());

        return [
            'document_type_id' => DocumentType::factory(),
            'key' => Str::snake($label),
            'label' => $label,
            'data_type' => FieldDataType::Text,
            'description' => null,
            'is_required' => false,
            'position' => 0,
            'columns' => null,
        ];
    }
}
