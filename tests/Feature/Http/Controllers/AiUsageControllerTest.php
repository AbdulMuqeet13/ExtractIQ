<?php

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('summarises ai cost by period, feature and model for admins', function () {
    AiUsageLog::factory()->create(['feature' => AiFeature::Extraction, 'model' => 'claude-opus-5-5', 'estimated_cost' => 0.05, 'input_tokens' => 4000, 'output_tokens' => 600]);
    AiUsageLog::factory()->create(['feature' => AiFeature::Classification, 'model' => 'claude-opus-5-5', 'estimated_cost' => 0.01, 'input_tokens' => 1000, 'output_tokens' => 50]);
    AiUsageLog::factory()->failed()->create(['feature' => AiFeature::Extraction, 'created_at' => now()->subDays(3)]);
    AiUsageLog::factory()->create(['estimated_cost' => 9, 'created_at' => now()->subDays(40)]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.usage'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/usage')
            ->where('summary.periods.today.calls', 2)
            ->where('summary.periods.today.cost', 0.06)
            ->where('summary.periods.last_7_days.calls', 3)
            ->where('summary.periods.last_7_days.failed', 1)
            ->where('summary.periods.last_30_days.input_tokens', 4000 + 1000 + AiUsageLog::query()->where('status', AiCallStatus::Failed)->value('input_tokens'))
            ->where('summary.by_feature.0.label', 'Extraction')
            ->where('summary.by_feature.0.calls', 2)
            ->where('summary.by_model.0.key', 'claude-opus-5-5')
            ->has('summary.daily_cost', 14)
            ->has('calls.data', 4));
});

it('filters recent calls by feature', function () {
    AiUsageLog::factory()->create(['feature' => AiFeature::Extraction]);
    AiUsageLog::factory()->create(['feature' => AiFeature::Repair]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.usage', ['feature' => 'repair']))
        ->assertInertia(fn (Assert $page) => $page->has('calls.data', 1)->where('calls.data.0.feature', 'Extraction repair'));
});

it('is only available to admins', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.usage'))->assertForbidden();
});
