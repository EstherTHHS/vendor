<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthInterface;
use App\Core\Request;
use App\Core\Response;
use App\Core\ViewInterface;
use App\Repositories\TransactionRepositoryInterface;

/** Purchase history: admins see every transaction, users see their own. */
final class TransactionsController
{
    public function __construct(
        private readonly TransactionRepositoryInterface $transactions,
        private readonly AuthInterface $auth,
        private readonly ViewInterface $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->auth->requireLogin();
        $result = $this->transactions->paginate(
            max(1, (int) $request->query('page', 1)),
            20,
            $this->auth->isAdmin() ? null : $this->auth->id()
        );
        return Response::html($this->view->render('transactions/index', [
            'title' => $this->auth->isAdmin() ? 'All transactions' : 'My purchases',
            'result' => $result,
        ]));
    }
}
