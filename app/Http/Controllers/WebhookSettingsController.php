<?php

namespace App\Http\Controllers;

use App\Models\DocumentType;
use App\Rules\AllowedWebhookUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class WebhookSettingsController extends Controller
{
    public function __invoke(Request $request, DocumentType $documentType): RedirectResponse
    {
        Gate::authorize('update', $documentType);

        $validated = $request->validate([
            'webhook_enabled' => ['boolean'],
            'webhook_url' => ['nullable', 'required_if_accepted:webhook_enabled', 'string', 'max:2048', new AllowedWebhookUrl],
        ], [
            'webhook_url.required_if_accepted' => 'Enter the URL that should receive approved documents.',
        ]);

        $documentType->forceFill([
            'webhook_enabled' => (bool) ($validated['webhook_enabled'] ?? false),
            'webhook_url' => $validated['webhook_url'] ?? null,
            'webhook_secret' => $documentType->webhook_secret ?? 'whsec_'.Str::random(40),
        ])->save();

        return Inertia::flash('toast', ['type' => 'success', 'message' => 'Webhook settings saved.'])->back();
    }
}
