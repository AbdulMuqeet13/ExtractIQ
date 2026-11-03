<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chat / Extraction Provider
    |--------------------------------------------------------------------------
    |
    | "anthropic", "openai" or "fake". The fake provider returns simulated
    | output so the demo runs without API keys or cost. The model name always
    | comes from the environment; nothing in the codebase hardcodes one.
    |
    */

    'provider' => env('AI_PROVIDER', 'fake'),

    'model' => env('AI_MODEL'),

    /*
    |--------------------------------------------------------------------------
    | Embedding Provider
    |--------------------------------------------------------------------------
    |
    | "openai" or "fake". Anthropic does not offer an embeddings endpoint.
    |
    */

    'embedding_provider' => env('AI_EMBEDDING_PROVIDER', 'fake'),

    'embedding_model' => env('AI_EMBEDDING_MODEL'),

    /*
    |--------------------------------------------------------------------------
    | Reliability
    |--------------------------------------------------------------------------
    |
    | Rate limits (429), overloads (529), server errors (5xx) and timeouts are
    | retried with exponential backoff, honouring the provider's retry-after
    | header up to max_backoff_seconds.
    |
    */

    'max_retries' => (int) env('AI_MAX_RETRIES', 3),

    'timeout_seconds' => (int) env('AI_TIMEOUT', 180),

    'max_backoff_seconds' => (int) env('AI_MAX_BACKOFF', 30),

    /*
    |--------------------------------------------------------------------------
    | Provider Credentials
    |--------------------------------------------------------------------------
    */

    'providers' => [
        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
            'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
            'api_version' => env('ANTHROPIC_API_VERSION', '2026-10-21'),
            // low | medium | high | xhigh | max. Leave empty to use the model's default.
            'effort' => env('ANTHROPIC_EFFORT'),
            // Server-side refusal fallback. Supported on Claude Opus 5.5, Opus 5,
            // Fable 5.1 and Sonnet 5.5; disable it for other models.
            'refusal_fallback' => (bool) env('ANTHROPIC_REFUSAL_FALLBACK', true),
        ],

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'organization' => env('OPENAI_ORGANIZATION'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pricing (USD per million tokens)
    |--------------------------------------------------------------------------
    |
    | Used to estimate the cost of every call in ai_usage_logs and to enforce
    | the demo's daily spend cap. The table holds Anthropic list prices; set
    | AI_PRICE_* to price any other model (OpenAI, newer releases, discounts).
    |
    */

    'pricing' => [
        'claude-fable-5-1' => ['input' => 10.00, 'output' => 50.00],
        'claude-opus-5-5' => ['input' => 4.00, 'output' => 20.00],
        'claude-opus-5' => ['input' => 5.00, 'output' => 25.00],
        'claude-sonnet-5-5' => ['input' => 2.00, 'output' => 10.00],
        'claude-sonnet-5' => ['input' => 2.00, 'output' => 10.00],
        'claude-haiku-5-5' => ['input' => 0.10, 'output' => 0.50],
    ],

    'price_overrides' => [
        'input' => env('AI_PRICE_INPUT_PER_MTOK'),
        'output' => env('AI_PRICE_OUTPUT_PER_MTOK'),
        'embedding' => env('AI_EMBEDDING_PRICE_PER_MTOK'),
    ],

];
