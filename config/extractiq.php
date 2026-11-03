<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Branding Defaults
    |--------------------------------------------------------------------------
    |
    | White-label defaults used until an admin saves their own values on the
    | branding settings page. Saved values are stored in the settings table.
    |
    */

    'branding' => [
        'brand_name' => env('BRAND_NAME', 'ExtractIQ'),
        'primary_color' => env('BRAND_PRIMARY_COLOR', '#4f46e5'),
        'support_email' => env('BRAND_SUPPORT_EMAIL', 'support@extractiq.test'),
        'logo_path' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Seeded Admin Account
    |--------------------------------------------------------------------------
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Demo Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@extractiq.test'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | The effective file size limit is the lower of max_file_size_kb and PHP's
    | upload_max_filesize / post_max_size settings.
    |
    */

    'uploads' => [
        'disk' => env('DOCUMENTS_DISK', 'local'),
        'max_file_size_kb' => (int) env('UPLOAD_MAX_FILE_KB', 10240),
        'max_files_per_upload' => (int) env('UPLOAD_MAX_FILES', 10),
        'max_pages' => (int) env('UPLOAD_MAX_PAGES', 30),
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    |
    | When block_private_networks is on (the default in demo mode), webhooks
    | may only target public addresses, so a demo visitor cannot use the app
    | to probe internal services. The app's own test inbox is always allowed.
    |
    */

    'webhooks' => [
        'block_private_networks' => (bool) env('WEBHOOKS_BLOCK_PRIVATE_NETWORKS', env('DEMO_MODE', false)),
        'timeout_seconds' => (int) env('WEBHOOKS_TIMEOUT', 10),
        'inbox_retention' => 50,
    ],

];
