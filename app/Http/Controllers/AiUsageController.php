<?php

namespace App\Http\Controllers;

use App\Enums\AiFeature;
use App\Services\Insights\AiUsageReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AiUsageController extends Controller
{
    public function __invoke(Request $request, AiUsageReport $report): Response
    {
        Gate::authorize('view-ai-usage');

        $feature = AiFeature::tryFrom($request->string('feature')->toString());

        return Inertia::render('admin/usage', [
            'summary' => $report->summary(),
            'calls' => $report->recentCalls($feature),
            'features' => array_map(fn (AiFeature $case): array => ['value' => $case->value, 'label' => $case->label()], AiFeature::cases()),
            'filters' => ['feature' => $feature?->value],
        ]);
    }
}
