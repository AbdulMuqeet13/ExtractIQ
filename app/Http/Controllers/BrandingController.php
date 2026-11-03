<?php

namespace App\Http\Controllers;

use App\Actions\Branding\UpdateBranding;
use App\Http\Requests\UpdateBrandingRequest;
use App\Services\BrandingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BrandingController extends Controller
{
    public function edit(BrandingSettings $branding): Response
    {
        Gate::authorize('manage-branding');

        return Inertia::render('settings/branding', [
            'branding' => [
                ...$branding->all(),
                'logo_url' => $branding->logoUrl(),
            ],
        ]);
    }

    public function update(UpdateBrandingRequest $request, UpdateBranding $updateBranding): RedirectResponse
    {
        $updateBranding->handle(
            $request->brandingAttributes(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
        );

        return Inertia::flash('toast', ['type' => 'success', 'message' => 'Branding updated.'])->back();
    }
}
