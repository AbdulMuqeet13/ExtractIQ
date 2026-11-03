<?php

use App\Services\AI\Exceptions\AiRateLimitedException;
use App\Services\AI\Exceptions\AiSpendCapReachedException;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('web')->post('/_test/ai-failure', fn () => throw AiRateLimitedException::afterRetries('Anthropic', 4));
    Route::middleware('web')->post('/_test/ai-budget', fn () => throw AiSpendCapReachedException::forToday(5));
});

it('redirects back with a friendly toast when an ai call fails', function () {
    $this->from('/dashboard')
        ->post('/_test/ai-failure')
        ->assertRedirect('/dashboard')
        ->assertInertiaFlash('toast.message', 'The AI service is busy right now. Please try again in a minute.');
});

it('returns only the friendly message as json for api style requests', function (string $uri, string $message) {
    $this->postJson($uri)
        ->assertServiceUnavailable()
        ->assertExactJson(['message' => $message]);
})->with([
    'transient failure' => ['/_test/ai-failure', 'The AI service is busy right now. Please try again in a minute.'],
    'budget exhausted' => ['/_test/ai-budget', "Today's AI demo budget has been used up. AI features will be back tomorrow. Everything else keeps working."],
]);
