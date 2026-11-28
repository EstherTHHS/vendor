<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Response;

/** GET /api – lists endpoints (discoverability). */
final class ApiIndexController
{
    public function index(): Response
    {
        return Response::json([
            'name' => 'Vending Machine API',
            'auth' => 'POST /api/auth/login with {"username","password"}, then send "Authorization: Bearer <token>"',
            'endpoints' => [
                'POST /api/auth/login', 'GET /api/auth/me',
                'GET /api/products?page=&per_page=&sort=id|name|price|quantity_available&dir=asc|desc',
                'GET /api/products/{id}', 'POST /api/products (admin)', 'PUT /api/products/{id} (admin)',
                'DELETE /api/products/{id} (admin)', 'POST /api/products/{id}/purchase {"quantity"}',
                'GET /api/transactions', 'GET /api/transactions/{id}',
            ],
        ]);
    }
}
