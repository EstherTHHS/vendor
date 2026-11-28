<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\AuthInterface;
use App\Core\JwtService;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\UserRepositoryInterface;

final class AuthApiController
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly JwtService $jwt,
        private readonly AuthInterface $auth,
    ) {
    }

    /** POST /api/auth/login {username, password} → {token, token_type, expires_in, user} */
    public function login(Request $request): Response
    {
        $errors = Validator::make($request->body, ['username' => 'required|string', 'password' => 'required|string']);
        if ($errors !== []) {
            return ApiResponse::validation($errors);
        }
        $user = $this->users->findByUsername((string) $request->input('username'));
        if ($user === null || !password_verify((string) $request->input('password'), $user['password_hash'])) {
            return ApiResponse::error(401, 'Invalid credentials.');
        }
        $public = ['id' => (int) $user['id'], 'username' => $user['username'], 'role' => $user['role']];
        return Response::json([
            'token'      => $this->jwt->issue($public),
            'token_type' => 'Bearer',
            'expires_in' => $this->jwt->ttl(),
            'user'       => $public,
        ]);
    }

    /** GET /api/auth/me */
    public function me(Request $request): Response
    {
        $this->auth->requireLogin();
        return Response::json(['data' => $this->auth->user()]);
    }
}
