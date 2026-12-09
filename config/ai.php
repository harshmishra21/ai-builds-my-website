<?php

return [
    'mock' => filter_var(env('MOCK_AI', false), FILTER_VALIDATE_BOOLEAN),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'verifier_model' => env('GEMINI_VERIFIER_MODEL', env('GEMINI_MODEL', 'gemini-2.5-flash')),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('AI_REQUEST_TIMEOUT', 45),
    ],

    'search' => [
        'provider' => env('SEARCH_PROVIDER', 'none'), // none | serper | tavily | google
        'api_key' => env('SEARCH_API_KEY'),
        'google_cx' => env('SEARCH_GOOGLE_CX'),
    ],

    'fetcher' => [
        'timeout' => (int) env('LINK_FETCH_TIMEOUT', 12),
        'max_bytes' => (int) env('LINK_FETCH_MAX_BYTES', 2097152),
        'max_redirects' => 3,
    ],

    'uploads' => [
        'max_kb' => (int) env('MAX_UPLOAD_KB', 10240),
    ],
];
