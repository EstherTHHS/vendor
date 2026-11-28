<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\AuthInterface;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\TransactionRepositoryInterface;

final class TransactionsApiController
{
    public function __construct(
        private readonly TransactionRepositoryInterface $transactions,
        private readonly AuthInterface $auth,
    ) {
    }

    /** GET /api/transactions – admins: all, users: own */
    public function index(Request $request): Response
    {
        $this->auth->requireLogin();
        $result = $this->transactions->paginate(
            max(1, (int) $request->query('page', 1)),
            (int) $request->query('per_page', 20),
            $this->auth->isAdmin() ? null : $this->auth->id()
        );
        return Response::json([
            'data' => $result['items'],
            'meta' => ['total' => $result['total'], 'page' => $result['page'], 'per_page' => $result['per_page'], 'last_page' => $result['last_page']],
        ]);
    }

    /** GET /api/transactions/{id} */
    public function show(Request $request, int $id): Response
    {
        $this->auth->requireLogin();
        $tx = $this->transactions->find($id);
        if ($tx === null || (!$this->auth->isAdmin() && $tx['user_id'] !== $this->auth->id())) {
            throw new HttpException(404, 'Transaction not found.');
        }
        return Response::json(['data' => $tx]);
    }
}
