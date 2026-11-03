<?php

use App\Enums\AiFeature;
use App\Models\AiUsageLog;

it('reports a reachable provider with tokens and cost', function () {
    config(['ai.provider' => 'fake']);

    $this->artisan('ai:check')
        ->expectsOutputToContain('The AI provider is reachable.')
        ->assertSuccessful();

    expect(AiUsageLog::query()->sole()->feature)->toBe(AiFeature::ConnectionCheck);
});

it('fails with the technical reason when the provider is misconfigured', function () {
    config(['ai.provider' => 'anthropic', 'ai.model' => 'claude-opus-5-5', 'ai.providers.anthropic.api_key' => null]);

    $this->artisan('ai:check')
        ->expectsOutputToContain('ANTHROPIC_API_KEY is missing')
        ->assertFailed();
});
