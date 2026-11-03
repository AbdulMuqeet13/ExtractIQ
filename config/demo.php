<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Mode
    |--------------------------------------------------------------------------
    |
    | Turns on the safety rails for a public demo: rate limits, upload limits,
    | a per-user document cap, one-click demo accounts, and a daily global AI
    | spend cap based on ai_usage_logs.
    |
    */

    'enabled' => (bool) env('DEMO_MODE', false),

    'daily_ai_spend_cap_usd' => (float) env('DEMO_DAILY_AI_SPEND_CAP', 5),

    'max_file_size_kb' => (int) env('DEMO_MAX_FILE_KB', 5120),

    'max_documents_per_user' => (int) env('DEMO_MAX_DOCUMENTS_PER_USER', 40),

    'rate_limits' => [
        // Uploads, re-processing and webhook tests: everything that spends AI or network.
        'actions_per_hour_per_user' => (int) env('DEMO_ACTIONS_PER_HOUR_PER_USER', 30),
        'actions_per_hour_per_ip' => (int) env('DEMO_ACTIONS_PER_HOUR_PER_IP', 60),
        'demo_accounts_per_hour_per_ip' => (int) env('DEMO_ACCOUNTS_PER_HOUR_PER_IP', 5),
        'requests_per_minute_per_ip' => (int) env('DEMO_REQUESTS_PER_MINUTE_PER_IP', 120),
    ],

    // When demo:reset runs from the scheduler (daily, at this time, app timezone).
    'reset_at' => env('DEMO_RESET_AT', '03:00'),

];
