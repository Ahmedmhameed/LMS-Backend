<?php

return [

    'api_key' => env('AI_API_KEY'),
    'base_url' => env('AI_BASE_URL'),
    'allowed_hosts' => explode(',', (string) env('AI_ALLOWED_HOSTS', '')),
    'allow_loopback' => (bool) env('AI_ALLOW_LOOPBACK', false),
    'env_fallback' => (bool) env('AI_ENV_FALLBACK', false),

    /*
    |--------------------------------------------------------------------------
    | Selectable AI Models
    |--------------------------------------------------------------------------
    |
    | Curated catalog of models exposed in the admin AI Settings UI. Each entry
    | maps a stable key to its provider and the provider-specific model id.
    |
    */

    'models' => [
        'gpt-4o' => [
            'provider' => 'openai',
            'id' => 'gpt-4o',
            'label' => 'GPT-4o',
        ],
        'gpt-4-turbo' => [
            'provider' => 'openai',
            'id' => 'gpt-4-turbo',
            'label' => 'GPT-4 Turbo',
        ],
        'gpt-4o-mini' => [
            'provider' => 'openai',
            'id' => 'gpt-4o-mini',
            'label' => 'GPT-4o mini',
        ],
        'claude-3-5-sonnet' => [
            'provider' => 'anthropic',
            'id' => 'claude-3-5-sonnet-latest',
            'label' => 'Claude 3.5 Sonnet',
        ],
        'claude-3-haiku' => [
            'provider' => 'anthropic',
            'id' => 'claude-3-haiku-20240307',
            'label' => 'Claude 3 Haiku',
        ],
        'claude-3-opus' => [
            'provider' => 'anthropic',
            'id' => 'claude-3-opus-latest',
            'label' => 'Claude 3 Opus',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Default AI Settings
    |--------------------------------------------------------------------------
    |
    | Used by the gateway binding when no row exists in the `settings` table
    | yet. These mirror what the admin UI seeds on first deploy.
    |
    */

    'defaults' => [
        'primary_model' => 'gpt-4o',
        'fallback_model' => 'gpt-4-turbo',
        'timeout_ms' => 30000,
        'max_retries' => 3,
        'token_limit' => 4096,
        'temperature' => 0.7,
        'grading_mode' => 'review_required',
    ],

];
