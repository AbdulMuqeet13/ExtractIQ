<?php

namespace App\Actions\Webhooks;

use App\Enums\WebhookDeliveryStatus;
use App\Jobs\DeliverWebhook;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\WebhookDelivery;

class QueueWebhookDelivery
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(DocumentType $documentType, string $event, array $payload, ?Document $document = null): WebhookDelivery
    {
        $delivery = $documentType->user->webhookDeliveries()->create([
            'document_type_id' => $documentType->id,
            'document_id' => $document?->id,
            'event' => $event,
            'url' => (string) $documentType->webhook_url,
            'payload' => $payload,
            'status' => WebhookDeliveryStatus::Pending,
        ]);

        DeliverWebhook::dispatch($delivery);

        return $delivery;
    }
}
