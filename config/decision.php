<?php

return [
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
        'timeout_ms' => env('GROQ_TIMEOUT_MS', 6000),
        'max_input_chars' => env('GROQ_MAX_INPUT_CHARS', 20000),
    ],
    'max_reroll' => env('MAX_REROLL', 2),
    'swagger_enabled' => env('SWAGGER_ENABLED', false),
];
