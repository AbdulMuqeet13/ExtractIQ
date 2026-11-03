<?php

namespace App\Http\Controllers;

use App\Enums\WebhookDeliveryStatus;
use App\Models\WebhookDelivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WebhookDeliveryController extends Controller
{
    public function index(Request $request): Response
    {
        $status = WebhookDeliveryStatus::tryFrom($request->string('status')->toString());

        $deliveries = $request->user()->webhookDeliveries()
            ->with(['documentType:id,name', 'document:id,original_name'])
            ->when($status, fn (Builder $query, WebhookDeliveryStatus $status) => $query->where('status', $status))
            ->latest()
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('webhooks/index', [
            'deliveries' => $deliveries->through(fn (WebhookDelivery $delivery): array => [
                'id' => $delivery->id,
                'event' => $delivery->event,
                'url' => $delivery->url,
                'status' => $delivery->status->value,
                'status_label' => $delivery->status->label(),
                'attempts' => $delivery->attempts,
                'response_status' => $delivery->response_status,
                'response_body' => $delivery->response_body,
                'error_message' => $delivery->error_message,
                'duration_ms' => $delivery->duration_ms,
                'payload' => $delivery->payload,
                'document_type' => $delivery->documentType?->name,
                'document' => $delivery->document === null ? null : ['id' => $delivery->document->id, 'name' => $delivery->document->original_name],
                'next_retry_at' => $delivery->next_retry_at?->toIso8601String(),
                'delivered_at' => $delivery->delivered_at?->toIso8601String(),
                'created_at' => $delivery->created_at?->toIso8601String(),
            ]),
            'hasPending' => $request->user()->webhookDeliveries()->where('status', WebhookDeliveryStatus::Pending)->exists(),
            'filters' => ['status' => $status?->value],
        ]);
    }
}
