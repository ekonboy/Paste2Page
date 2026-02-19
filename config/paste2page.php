<?php

return [
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'max_tokens' => (int) env('OPENAI_MAX_TOKENS', 2200),
        'temperature' => (float) env('OPENAI_TEMPERATURE', 0.2),
        'timeout' => (int) env('OPENAI_TIMEOUT', 60),
    ],
    'import' => [
        'timeout' => (int) env('IMPORT_TIMEOUT', 15),
        'max_images' => (int) env('IMPORT_MAX_IMAGES', 10),
    ],
];
