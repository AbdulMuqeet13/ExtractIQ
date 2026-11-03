<?php

namespace App\Listeners;

use App\Actions\Webhooks\QueueWebhookDelivery;
use App\Events\DocumentApproved;
use App\Services\Webhooks\WebhookPayloadBuilder;

class SendApprovedDocumentWebhook
{
    public function __construct(
        private QueueWebhookDelivery $queueWebhookDelivery,
        private WebhookPayloadBuilder $payloads,
    ) {}

    public function handle(DocumentApproved $event): void
    {
        $documentType = $event->document->documentType;

        if ($documentType === null || ! $documentType->sendsWebhooks()) {
            return;
        }

        $this->queueWebhookDelivery->handle(
            $documentType,
            WebhookPayloadBuilder::APPROVED_EVENT,
            $this->payloads->forApprovedDocument($event->document),
            $event->document,
        );
    }
}
