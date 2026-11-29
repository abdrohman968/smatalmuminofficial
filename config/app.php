<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'smatalmuminofficial',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL),
    'url' => rtrim($_ENV['APP_URL'] ?? '', '/'),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Asia/Jakarta',
    'key' => $_ENV['APP_KEY'] ?? '',
    'max_upload_mb' => (int)($_ENV['MAX_UPLOAD_MB'] ?? 64),
    'session_lifetime' => (int)($_ENV['SESSION_LIFETIME'] ?? 7200),
];
