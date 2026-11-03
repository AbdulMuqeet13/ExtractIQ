<?php

namespace Database\Factories;

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Enums\AiProvider;
use App\Models\AiUsageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsageLog>
 */
class AiUsageLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'feature' => AiFeature::Extraction,
            'provider' => AiProvider::Anthropic,
            'model' => 'test-model',
            'input_tokens' => fake()->numberBetween(1000, 6000),
            'output_tokens' => fake()->numberBetween(200, 1500),
            'estimated_cost' => fake()->randomFloat(6, 0.001, 0.05),
            'duration_ms' => fake()->numberBetween(1500, 12000),
            'status' => AiCallStatus::Success,
            'error_message' => null,
        ];
    }

    /**
     * Indicate that the call failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AiCallStatus::Failed,
            'output_tokens' => 0,
            'estimated_cost' => 0,
            'error_message' => 'The AI service returned an error.',
        ]);
    }
}
