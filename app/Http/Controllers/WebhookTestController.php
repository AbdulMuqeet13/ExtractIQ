<?php

namespace App\Http\Controllers;

use App\Actions\Webhooks\QueueWebhookDelivery;
use App\Models\DocumentType;
use App\Services\Webhooks\WebhookPayloadBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class WebhookTestController extends Controller
{
    public function __invoke(DocumentType $documentType, QueueWebhookDelivery $queueWebhookDelivery, WebhookPayloadBuilder $payloads): RedirectResponse
    {
        Gate::authorize('update', $documentType);

        if (blank($documentType->webhook_url) || blank($documentType->webhook_secret)) {
            throw ValidationException::withMessages(['webhook_url' => 'Save a webhook URL before sending a test.']);
        }

        $queueWebhookDelivery->handle($documentType, WebhookPayloadBuilder::TEST_EVENT, $payloads->sample($documentType));

        return Inertia::flash('toast', ['type' => 'info', 'message' => 'Test webhook queued. Check the delivery log in a moment.'])->back();
    }
}
