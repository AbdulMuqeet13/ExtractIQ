<?php

namespace Database\Factories;

use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DocumentType>
 */
class DocumentTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->word().' '.fake()->word());

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'builtin_key' => null,
            'minutes_per_document' => 5,
            'business_rules' => [],
        ];
    }

    /**
     * Mark the type as a workspace copy of a built-in type.
     */
    public function builtin(string $key = 'invoice'): static
    {
        return $this->state(fn (array $attributes) => [
            'builtin_key' => $key,
        ]);
    }
}
