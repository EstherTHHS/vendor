<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\SessionAuth;
use App\Core\Validator;
use App\Core\ViewInterface;
use App\Repositories\UserRepositoryInterface;

final class AuthController
{
    public function __construct(
        private readonly SessionAuth $auth,
        private readonly UserRepositoryInterface $users,
        private readonly ViewInterface $view,
        private readonly Session $session,
        private readonly Router $router,
    ) {
    }

    public function loginForm(Request $request): Response
    {
        return Response::html($this->view->render('auth/login', ['title' => 'Log in', 'old' => [], 'errors' => []]));
    }

    public function login(Request $request): Response
    {
        $errors = Validator::make($request->body, ['username' => 'required', 'password' => 'required']);
        if ($errors === [] && !$this->auth->attempt((string) $request->input('username'), (string) $request->input('password'))) {
            $errors['username'] = 'Invalid username or password.';
        }
        if ($errors !== []) {
            return Response::html($this->view->render('auth/login', [
                'title' => 'Log in', 'old' => ['username' => $request->input('username')], 'errors' => $errors,
            ]), 422);
        }
        $this->session->flash('success', 'Welcome back, ' . $this->auth->user()['username'] . '!');
        $intended = $this->session->get('intended');
        $this->session->remove('intended');
        $target = is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')
            ? $intended : $this->router->url('products.index');
        return Response::redirect($target);
    }

    public function registerForm(Request $request): Response
    {
        return Response::html($this->view->render('auth/register', ['title' => 'Register', 'old' => [], 'errors' => []]));
    }

    public function register(Request $request): Response
    {
        $errors = Validator::make($request->body, [
            'username'              => 'required|string|maxlen:50',
            'password'              => 'required|string',
            'password_confirmation' => 'required',
        ]);
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');
        if (!isset($errors['username']) && !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errors['username'] = 'Username must be 3–50 characters: letters, numbers, . _ -';
        }
        if (!isset($errors['password']) && strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        }
        if (!isset($errors['password_confirmation']) && $password !== $request->input('password_confirmation')) {
            $errors['password_confirmation'] = 'Passwords do not match.';
        }
        if (!isset($errors['username']) && $this->users->findByUsername($username) !== null) {
            $errors['username'] = 'This username is taken.';
        }
        if ($errors !== []) {
            return Response::html($this->view->render('auth/register', [
                'title' => 'Register', 'old' => ['username' => $username], 'errors' => $errors,
            ]), 422);
        }

        // Self-registration always creates a regular "user"; admins are seeded.
        $id = $this->users->create($username, $password, 'user');
        $this->auth->login(['id' => $id, 'username' => $username, 'role' => 'user']);
        $this->session->flash('success', 'Account created. Welcome!');
        return Response::redirect($this->router->url('products.index'));
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();
        return Response::redirect($this->router->url('login'));
    }
}
