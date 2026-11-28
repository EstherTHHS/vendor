<?php

declare(strict_types=1);

namespace App\Core;

use ReflectionClass;
use ReflectionMethod;
use RuntimeException;

/**
 * Router supporting both an explicit route table ($router->get(...)) and
 * attribute routes declared with #[Route] on controller methods.
 *
 * Placeholders: {id} matches digits, {slug} matches a-z0-9-, {name:regex} for custom patterns,
 * anything else matches a single path segment.
 */
final class Router
{
    /** @var list<array{methods:list<string>,path:string,regex:string,handler:array{0:class-string,1:string},middleware:list<string>,name:?string}> */
    private array $routes = [];

    /** @var array<string, string> name => path template */
    private array $named = [];

    /** @param array{0:class-string,1:string} $handler */
    public function get(string $path, array $handler, array $middleware = [], ?string $name = null): self
    {
        return $this->add(['GET'], $path, $handler, $middleware, $name);
    }

    public function post(string $path, array $handler, array $middleware = [], ?string $name = null): self
    {
        return $this->add(['POST'], $path, $handler, $middleware, $name);
    }

    public function put(string $path, array $handler, array $middleware = [], ?string $name = null): self
    {
        return $this->add(['PUT', 'PATCH'], $path, $handler, $middleware, $name);
    }

    public function delete(string $path, array $handler, array $middleware = [], ?string $name = null): self
    {
        return $this->add(['DELETE'], $path, $handler, $middleware, $name);
    }

    /**
     * @param list<string> $methods
     * @param array{0:class-string,1:string} $handler
     * @param list<string> $middleware
     */
    public function add(array $methods, string $path, array $handler, array $middleware = [], ?string $name = null): self
    {
        $path = '/' . trim($path, '/');
        $this->routes[] = [
            'methods'    => array_map('strtoupper', $methods),
            'path'       => $path,
            'regex'      => $this->compile($path),
            'handler'    => $handler,
            'middleware' => $middleware,
            'name'       => $name,
        ];
        if ($name !== null) {
            $this->named[$name] = $path;
        }
        return $this;
    }

    /**
     * Attribute routing: scans public methods of the controller for #[Route(...)].
     * @param class-string $controller
     */
    public function registerAttributes(string $controller): self
    {
        $reflection = new ReflectionClass($controller);
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            foreach ($method->getAttributes(Route::class) as $attribute) {
                /** @var Route $route */
                $route = $attribute->newInstance();
                $this->add($route->methods, $route->path, [$controller, $method->getName()], $route->middleware, $route->name);
            }
        }
        return $this;
    }

    /**
     * @return array{handler:array{0:class-string,1:string},params:array<string,string|int>,middleware:list<string>}
     * @throws HttpException 404 / 405
     */
    public function match(string $method, string $path): array
    {
        $path = '/' . trim($path, '/');
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            $methods = $route['methods'];
            if (in_array('GET', $methods, true)) {
                $methods[] = 'HEAD';
            }
            if (!in_array($method, $methods, true)) {
                $allowed = array_merge($allowed, $route['methods']);
                continue;
            }
            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = ctype_digit($value) ? (int) $value : $value;
                }
            }
            return ['handler' => $route['handler'], 'params' => $params, 'middleware' => $route['middleware']];
        }
        if ($allowed !== []) {
            throw new HttpException(405, 'Method not allowed. Allowed: ' . implode(', ', array_unique($allowed)));
        }
        throw new HttpException(404, 'Page not found.');
    }

    /** Build a URL from a named route. */
    public function url(string $name, array $params = [], array $query = []): string
    {
        if (!isset($this->named[$name])) {
            throw new RuntimeException("Route [$name] is not defined.");
        }
        $url = preg_replace_callback('/\{(\w+)(?::[^}]+)?\}/', static function (array $m) use (&$params, $name) {
            if (!array_key_exists($m[1], $params)) {
                throw new RuntimeException("Missing parameter [{$m[1]}] for route [$name].");
            }
            $value = $params[$m[1]];
            unset($params[$m[1]]);
            return rawurlencode((string) $value);
        }, $this->named[$name]);

        $query = array_filter($query + $params, static fn ($v) => $v !== null && $v !== '');
        return $url . ($query ? '?' . http_build_query($query) : '');
    }

    /** @return list<array{methods:list<string>,path:string,name:?string,middleware:list<string>,handler:string}> */
    public function routes(): array
    {
        return array_map(static fn (array $r) => [
            'methods'    => $r['methods'],
            'path'       => $r['path'],
            'name'       => $r['name'],
            'middleware' => $r['middleware'],
            'handler'    => $r['handler'][0] . '@' . $r['handler'][1],
        ], $this->routes);
    }

    private function compile(string $path): string
    {
        $parts = preg_split('/(\{\w+(?::[^}]+)?\})/', $path, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $regex = '';
        foreach ($parts as $part) {
            if (preg_match('/^\{(\w+)(?::([^}]+))?\}$/', $part, $m)) {
                $pattern = $m[2] ?? match ($m[1]) {
                    'id'    => '\d+',
                    'slug'  => '[a-z0-9]+(?:-[a-z0-9]+)*',
                    default => '[^/]+',
                };
                $regex .= '(?P<' . $m[1] . '>' . $pattern . ')';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }
        return '#^' . $regex . '$#';
    }
}
