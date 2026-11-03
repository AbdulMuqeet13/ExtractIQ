<?php

namespace App\Http\Controllers;

use App\Actions\Webhooks\RetryWebhookDelivery;
use App\Models\WebhookDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class RetryWebhookDeliveryController extends Controller
{
    public function __invoke(WebhookDelivery $delivery, RetryWebhookDelivery $retryWebhookDelivery): RedirectResponse
    {
        Gate::authorize('retry', $delivery);

        $retryWebhookDelivery->handle($delivery);

        return Inertia::flash('toast', ['type' => 'info', 'message' => 'Retrying delivery.'])->back();
    }
}
