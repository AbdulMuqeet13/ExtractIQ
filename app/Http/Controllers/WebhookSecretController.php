<?php

namespace App\Http\Controllers;

use App\Models\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class WebhookSecretController extends Controller
{
    /**
     * Rotate the signing secret.
     */
    public function __invoke(DocumentType $documentType): RedirectResponse
    {
        Gate::authorize('update', $documentType);

        $documentType->forceFill(['webhook_secret' => 'whsec_'.Str::random(40)])->save();

        return Inertia::flash('toast', ['type' => 'success', 'message' => 'New signing secret created. Update it in the receiving system.'])->back();
    }
}
