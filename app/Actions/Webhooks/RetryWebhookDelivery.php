<?php

namespace App\Actions\Webhooks;

use App\Enums\WebhookDeliveryStatus;
use App\Jobs\DeliverWebhook;
use App\Models\WebhookDelivery;

class RetryWebhookDelivery
{
    /**
     * Start a fresh delivery cycle, sending to the type's current URL.
     */
    public function handle(WebhookDelivery $delivery): void
    {
        $delivery->forceFill([
            'url' => $delivery->documentType->webhook_url ?? $delivery->url,
            'status' => WebhookDeliveryStatus::Pending,
            'attempts' => 0,
            'error_message' => null,
            'next_retry_at' => null,
        ])->save();

        DeliverWebhook::dispatch($delivery);
    }
}
