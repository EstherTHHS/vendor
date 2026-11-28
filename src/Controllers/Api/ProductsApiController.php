<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\AuthInterface;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Route;
use App\Repositories\ProductRepositoryInterface;
use App\Services\ProductValidator;
use App\Services\PurchaseException;
use App\Services\PurchaseServiceInterface;

/**
 * REST API for products. Reads need a valid token; writes need the admin role.
 */
final class ProductsApiController
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductValidator $validator,
        private readonly PurchaseServiceInterface $purchases,
        private readonly AuthInterface $auth,
    ) {
    }

    /** GET /api/products?page=&per_page=&sort=&dir= */
    public function index(Request $request): Response
    {
        $result = $this->products->paginate(
            max(1, (int) $request->query('page', 1)),
            (int) $request->query('per_page', 10),
            (string) $request->query('sort', 'id'),
            (string) $request->query('dir', 'asc'),
        );
        return Response::json([
            'data' => array_map([$this, 'transform'], $result['items']),
            'meta' => [
                'total' => $result['total'], 'page' => $result['page'], 'per_page' => $result['per_page'],
                'last_page' => $result['last_page'], 'sort' => $result['sort'], 'dir' => $result['dir'],
            ],
        ]);
    }

    /** GET /api/products/{id} */
    public function show(Request $request, int $id): Response
    {
        return Response::json(['data' => $this->transform($this->findOrFail($id))]);
    }

    /** POST /api/products (admin) */
    public function store(Request $request): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        [$errors, $data] = $this->validator->validate($request->body);
        if ($errors !== []) {
            return ApiResponse::validation($errors);
        }
        $id = $this->products->create($data);
        return Response::json(['data' => $this->transform($this->findOrFail($id))], 201, ['Location' => "/api/products/$id"]);
    }

    /** PUT /api/products/{id} (admin) */
    public function update(Request $request, int $id): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        $this->findOrFail($id);
        [$errors, $data] = $this->validator->validate($request->body, $id);
        if ($errors !== []) {
            return ApiResponse::validation($errors);
        }
        $this->products->update($id, $data);
        return Response::json(['data' => $this->transform($this->findOrFail($id))]);
    }

    /** DELETE /api/products/{id} (admin) */
    public function destroy(Request $request, int $id): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        $this->findOrFail($id);
        $this->products->delete($id);
        return Response::json(null, 204);
    }

    /** POST /api/products/{id}/purchase {quantity} (any authenticated user) */
    #[Route('/api/products/{id}/purchase', methods: 'POST', name: 'api.products.purchase', middleware: ['api.auth'])]
    public function purchase(Request $request, int $id): Response
    {
        $this->auth->requireLogin();
        $quantity = filter_var($request->input('quantity', 1), FILTER_VALIDATE_INT);
        if ($quantity === false) {
            return ApiResponse::validation(['quantity' => 'Quantity must be a whole number.']);
        }
        try {
            $receipt = $this->purchases->purchase($id, (int) $this->auth->id(), $quantity);
        } catch (PurchaseException $e) {
            return match ($e->reason) {
                PurchaseException::NOT_FOUND    => ApiResponse::error(404, $e->getMessage()),
                PurchaseException::OUT_OF_STOCK => ApiResponse::error(409, $e->getMessage()),
                default                         => ApiResponse::validation(['quantity' => $e->getMessage()]),
            };
        }
        return Response::json(['data' => $receipt], 201);
    }

    /** @return array<string, mixed> */
    private function findOrFail(int $id): array
    {
        return $this->products->find($id) ?? throw new HttpException(404, 'Product not found.');
    }

    /** @param array<string, mixed> $p */
    private function transform(array $p): array
    {
        return [
            'id'                 => $p['id'],
            'name'               => $p['name'],
            'slug'               => slugify($p['name']),
            'price'              => $p['price'],
            'quantity_available' => $p['quantity_available'],
            'purchase_url'       => '/products/' . $p['id'] . '-' . slugify($p['name']) . '/purchase',
        ];
    }
}
