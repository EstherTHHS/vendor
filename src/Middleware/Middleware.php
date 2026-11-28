<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\AuthInterface;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\JwtService;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\SessionAuth;
use App\Core\TokenAuth;
use Closure;

/**
 * Named middleware used by the route table (role-based access control, CSRF, JWT).
 */
final class Middleware
{
    /** @return array<string, Closure(Request, Closure(Request): Response): Response> */
    public static function map(Container $c): array
    {
        return [
            // Web: must be logged in (role read from $_SESSION['user']['role']).
            'auth' => static function (Request $req, Closure $next) use ($c): Response {
                $c->get(SessionAuth::class)->requireLogin();
                return $next($req);
            },

            // Web: Admin only.
            'admin' => static function (Request $req, Closure $next) use ($c): Response {
                $c->get(SessionAuth::class)->requireRole(AuthInterface::ROLE_ADMIN);
                return $next($req);
            },

            // Web: logged-in users shouldn't see login/register.
            'guest' => static function (Request $req, Closure $next) use ($c): Response {
                if ($c->get(SessionAuth::class)->check()) {
                    return Response::redirect($c->get(Router::class)->url('products.index'));
                }
                return $next($req);
            },

            // Web: CSRF token on every state-changing form.
            'csrf' => static function (Request $req, Closure $next) use ($c): Response {
                if (!$c->get(Csrf::class)->validate($req->input('_token'))) {
                    throw new HttpException(419, 'Your session expired or the form is invalid. Please reload the page and try again.');
                }
                return $next($req);
            },

            // API: valid "Authorization: Bearer <jwt>" required.
            'api.auth' => static function (Request $req, Closure $next) use ($c): Response {
                $token = $req->bearerToken();
                $user = $token !== null ? $c->get(JwtService::class)->verify($token) : null;
                if ($user === null) {
                    throw new HttpException(401, 'Missing, invalid or expired token.');
                }
                $c->get(TokenAuth::class)->setUser($user);
                return $next($req->withAttribute('user', $user));
            },

            // API: token must carry the admin role (use after api.auth).
            'api.admin' => static function (Request $req, Closure $next) use ($c): Response {
                $c->get(TokenAuth::class)->requireRole(AuthInterface::ROLE_ADMIN);
                return $next($req);
            },
        ];
    }
}
