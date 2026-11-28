<?php

declare(strict_types=1);

namespace App\Core;

use App\Controllers\Api\ApiResponse;
use Closure;
use Throwable;

/**
 * HTTP kernel: matches the route, runs the named middleware pipeline, calls the controller
 * and converts exceptions into proper HTML or JSON error responses.
 */
final class Kernel
{
    /** @param array<string, Closure(Request, Closure(Request): Response): Response> $middleware */
    public function __construct(
        private readonly Router $router,
        private readonly Container $container,
        private readonly array $middleware,
        private readonly bool $debug = false,
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            $route = $this->router->match($request->method, $request->path);
            [$class, $method] = $route['handler'];
            $params = $route['params'];

            $core = function (Request $req) use ($class, $method, $params): Response {
                $controller = $this->container->get($class);
                return $controller->$method($req, ...$params);
            };

            $pipeline = array_reduce(
                array_reverse($route['middleware']),
                fn (Closure $next, string $name) => fn (Request $req): Response => $this->resolveMiddleware($name)($req, $next),
                $core
            );

            return $pipeline($request);
        } catch (HttpException $e) {
            return $this->renderHttpError($request, $e);
        } catch (Throwable $e) {
            error_log((string) $e);
            $message = $this->debug ? $e::class . ': ' . $e->getMessage() : 'Something went wrong.';
            return $this->renderHttpError($request, new HttpException(500, $message));
        }
    }

    private function resolveMiddleware(string $name): Closure
    {
        return $this->middleware[$name] ?? throw new \RuntimeException("Middleware [$name] is not defined.");
    }

    private function renderHttpError(Request $request, HttpException $e): Response
    {
        if ($request->isApi()) {
            return ApiResponse::error($e->status, $e->getMessage() ?: 'Error');
        }

        if ($e->status === 401) {
            $session = $this->container->get(Session::class);
            if ($request->method === 'GET') {
                $session->set('intended', $request->path . ($request->query ? '?' . http_build_query($request->query) : ''));
            }
            $session->flash('error', $e->getMessage() ?: 'Please log in.');
            return Response::redirect($this->router->url('login'));
        }

        $view = $this->container->get(ViewInterface::class);
        $template = in_array($e->status, [403, 404], true) ? 'errors/' . $e->status : 'errors/generic';
        return Response::html($view->render($template, [
            'title' => 'Error ' . $e->status, 'status' => $e->status, 'message' => $e->getMessage(),
        ]), $e->status);
    }
}
