<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthInterface;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Route;
use App\Core\Router;
use App\Core\Session;
use App\Core\ViewInterface;
use App\Repositories\ProductRepositoryInterface;
use App\Services\ProductValidator;
use App\Services\PurchaseException;
use App\Services\PurchaseServiceInterface;

/**
 * Web controller for products: listing (pagination + sorting), admin CRUD and the purchase flow.
 * All collaborators are injected so the controller can be unit-tested with mocks.
 */
final class ProductsController
{
    public const PER_PAGE_OPTIONS = [5, 10, 25, 50];

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductValidator $validator,
        private readonly PurchaseServiceInterface $purchases,
        private readonly AuthInterface $auth,
        private readonly ViewInterface $view,
        private readonly Session $session,
        private readonly Router $router,
    ) {
    }

    /** GET /products?page=1&per_page=10&sort=name&dir=asc */
    public function index(Request $request): Response
    {
        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }
        $result = $this->products->paginate(
            max(1, (int) $request->query('page', 1)),
            $perPage,
            (string) $request->query('sort', 'id'),
            (string) $request->query('dir', 'asc'),
        );

        return $this->render('products/index', ['title' => 'Products', 'result' => $result]);
    }

    /** GET /products/{id} */
    public function show(Request $request, int $id): Response
    {
        return $this->render('products/show', ['title' => 'Product details', 'product' => $this->findOrFail($id)]);
    }

    /** GET /products/create (Admin) */
    public function create(Request $request): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        return $this->render('products/create', ['title' => 'Add product', 'old' => [], 'errors' => []]);
    }

    /** POST /products (Admin) */
    public function store(Request $request): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        [$errors, $data] = $this->validator->validate($request->body);
        if ($errors !== []) {
            return $this->render('products/create', [
                'title' => 'Add product', 'old' => $request->body, 'errors' => $errors,
            ], 422);
        }
        $id = $this->products->create($data);
        $this->session->flash('success', "Product \"{$data['name']}\" created.");
        return Response::redirect($this->router->url('products.show', ['id' => $id]));
    }

    /** GET /products/{id}/edit (Admin) */
    public function edit(Request $request, int $id): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        $product = $this->findOrFail($id);
        return $this->render('products/edit', [
            'title' => 'Edit product', 'product' => $product, 'old' => $product, 'errors' => [],
        ]);
    }

    /** PUT /products/{id} (Admin) */
    public function update(Request $request, int $id): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        $product = $this->findOrFail($id);
        [$errors, $data] = $this->validator->validate($request->body, $id);
        if ($errors !== []) {
            return $this->render('products/edit', [
                'title' => 'Edit product', 'product' => $product, 'old' => $request->body, 'errors' => $errors,
            ], 422);
        }
        $this->products->update($id, $data);
        $this->session->flash('success', "Product \"{$data['name']}\" updated.");
        return Response::redirect($this->router->url('products.show', ['id' => $id]));
    }

    /** GET /products/{id}/delete (Admin) – confirmation page */
    public function delete(Request $request, int $id): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        return $this->render('products/delete', ['title' => 'Delete product', 'product' => $this->findOrFail($id)]);
    }

    /** DELETE /products/{id} (Admin) */
    public function destroy(Request $request, int $id): Response
    {
        $this->auth->requireRole(AuthInterface::ROLE_ADMIN);
        $product = $this->findOrFail($id);
        $this->products->delete($id);
        $this->session->flash('success', "Product \"{$product['name']}\" deleted.");
        return Response::redirect($this->router->url('products.index'));
    }

    /**
     * GET /products/{id}-{slug}/purchase – SEO-friendly purchase page, e.g. /products/1-coke/purchase.
     */
    #[Route('/products/{id}-{slug}/purchase', methods: 'GET', name: 'products.purchase', middleware: ['auth'])]
    public function purchaseForm(Request $request, int $id, string $slug = ''): Response
    {
        $this->auth->requireLogin();
        $product = $this->findOrFail($id);

        $canonical = slugify($product['name']);
        if ($slug !== $canonical) {
            // Wrong/outdated slug: permanent redirect to the canonical URL.
            return Response::redirect($this->purchaseUrl($product), 301);
        }

        return $this->render('products/purchase', [
            'title'   => 'Buy ' . $product['name'],
            'product' => $product,
            'old'     => ['quantity' => 1],
            'errors'  => [],
        ]);
    }

    /**
     * POST /products/{id}-{slug}/purchase – processes the purchase: validates quantity,
     * decrements stock and logs a transaction (via PurchaseService, in one DB transaction).
     */
    #[Route('/products/{id}-{slug}/purchase', methods: 'POST', name: 'products.purchase.store', middleware: ['auth', 'csrf'])]
    public function purchase(Request $request, int $id, string $slug = ''): Response
    {
        $this->auth->requireLogin();
        $product = $this->findOrFail($id);

        $rawQty = $request->input('quantity');
        $quantity = filter_var($rawQty, FILTER_VALIDATE_INT);
        if ($quantity === false) {
            return $this->purchaseError($product, $rawQty, 'Quantity must be a whole number.');
        }

        try {
            $receipt = $this->purchases->purchase($id, (int) $this->auth->id(), $quantity);
        } catch (PurchaseException $e) {
            if ($e->reason === PurchaseException::NOT_FOUND) {
                throw new HttpException(404, $e->getMessage());
            }
            return $this->purchaseError($product, $rawQty, $e->getMessage());
        }

        $this->session->flash('success', sprintf(
            'You bought %d × %s for %s. Thank you!',
            $receipt['quantity'],
            $receipt['product_name'],
            money($receipt['total_price'])
        ));
        return Response::redirect($this->purchaseUrl($product));
    }

    /** @param array<string, mixed> $product */
    private function purchaseError(array $product, mixed $rawQty, string $message): Response
    {
        return $this->render('products/purchase', [
            'title'   => 'Buy ' . $product['name'],
            'product' => $product,
            'old'     => ['quantity' => is_scalar($rawQty) ? (string) $rawQty : ''],
            'errors'  => ['quantity' => $message],
        ], 422);
    }

    /** @param array<string, mixed> $product */
    private function purchaseUrl(array $product): string
    {
        return $this->router->url('products.purchase', ['id' => $product['id'], 'slug' => slugify($product['name'])]);
    }

    /** @return array<string, mixed> */
    private function findOrFail(int $id): array
    {
        return $this->products->find($id) ?? throw new HttpException(404, 'Product not found.');
    }

    /** @param array<string, mixed> $data */
    private function render(string $template, array $data, int $status = 200): Response
    {
        return Response::html($this->view->render($template, $data), $status);
    }
}
