<?php

declare(strict_types=1);

use App\Core\Env;

Env::load(dirname(__DIR__) . '/.env');

return [
    'app' => [
        'env'   => Env::get('APP_ENV', 'production'),
        'debug' => filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'url'   => rtrim((string) Env::get('APP_URL', ''), '/'),
    ],
    'db' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => (int) Env::get('DB_PORT', '3306'),
        'name' => Env::get('DB_NAME', 'vending'),
        'user' => Env::get('DB_USER', 'root'),
        'pass' => Env::get('DB_PASS', ''),
    ],
    'jwt' => [
        'secret' => Env::get('JWT_SECRET', ''),
        'ttl'    => (int) Env::get('JWT_TTL', '3600'),
        'issuer' => Env::get('APP_URL', 'vending-machine'),
    ],
];
