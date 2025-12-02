<?php
/**
 * Application Configuration
 */

return [
    'app' => [
        'name' => 'Chatopia',
        'environment' => getenv('APP_ENV') ?: 'production',
        'debug' => getenv('APP_DEBUG') ?: false,
    ],
    'websocket' => [
        'host' => getenv('WS_HOST') ?: '0.0.0.0',
        'port' => getenv('WS_PORT') ?: 2346,
        'processes' => getenv('WS_PROCESSES') ?: 4,
    ],
    'session' => [
        'lifetime' => 24 * 60 * 60,  // 24 hours
        'secure' => getenv('SESSION_SECURE') ?: false,
        'http_only' => true,
        'same_site' => 'Lax',
    ],
    'security' => [
        'password_min_length' => 8,
        'password_require_uppercase' => true,
        'password_require_numbers' => true,
        'password_require_special' => true,
    ],
    'upload' => [
        'max_size' => 2 * 1024 * 1024,  // 2MB
        'allowed_types' => ['image/jpeg', 'image/png', 'image/webp'],
        'storage_path' => __DIR__ . '/../storage/uploads',
    ],
];
