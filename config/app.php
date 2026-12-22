<?php

return [

    'name' => env('APP_NAME', 'Clinica ULBRA'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    // Endereco publico do site. Em producao deve ser o https real: e dele que saem os
    // links dos e-mails (o host nunca vem de cabecalho enviado pelo visitante).
    // sem APP_URL, usa o endereco que o proprio Render informa
    'url' => env('APP_URL') ?: (env('RENDER_EXTERNAL_URL') ?: 'http://localhost'),

    'asset_url' => env('ASSET_URL'),

    'timezone' => 'UTC',

    'locale' => env('APP_LOCALE', 'pt_BR'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'pt_BR'),

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS', ''))),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
