<?php

namespace App\Http\Controllers;

use App\Models\WebhookInboxRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A built-in request catcher so prospects can watch webhooks arrive without
 * setting up a receiver of their own.
 */
class WebhookInboxController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('webhooks/inbox', [
            'inboxUrl' => route('webhook-inbox.receive', $user->webhookInboxToken()),
            'requests' => $user->webhookInboxRequests()->latest()->orderByDesc('id')->limit(20)->get()
                ->map(fn (WebhookInboxRequest $inboxRequest): array => [
                    'id' => $inboxRequest->id,
                    'headers' => $inboxRequest->headers,
                    'body' => $inboxRequest->body,
                    'signature_valid' => $inboxRequest->signature_valid,
                    'received_at' => $inboxRequest->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->webhookInboxRequests()->delete();

        return Inertia::flash('toast', ['type' => 'success', 'message' => 'Inbox cleared.'])->back();
    }
}
