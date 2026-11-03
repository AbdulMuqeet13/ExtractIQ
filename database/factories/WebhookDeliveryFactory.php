<?php

namespace Database\Factories;

use App\Enums\WebhookDeliveryStatus;
use App\Models\User;
use App\Models\WebhookDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookDelivery>
 */
class WebhookDeliveryFactory extends Factory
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
            'document_id' => null,
            'event' => 'document.approved',
            'url' => 'https://erp.example.test/hooks/extractiq',
            'payload' => ['event' => 'document.approved'],
            'status' => WebhookDeliveryStatus::Pending,
        ];
    }
}
