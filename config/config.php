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
        // DB_USERNAME / DB_PASSWORD are the names Wasmer Edge injects for its managed MySQL
        'user' => Env::get('DB_USER') ?? Env::get('DB_USERNAME', 'root'),
        'pass' => Env::get('DB_PASS') ?? Env::get('DB_PASSWORD', ''),
        'ssl'  => filter_var(Env::get('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN),
    ],
    'jwt' => [
        'secret' => Env::get('JWT_SECRET', ''),
        'ttl'    => (int) Env::get('JWT_TTL', '3600'),
        'issuer' => Env::get('APP_URL', 'vending-machine'),
    ],
];
