<?php

declare(strict_types=1);

namespace Gira\Core;

/**
 * Minimal regex router. Patterns use {name} placeholders, e.g.
 * /api/admin/orders/{id}/payment. Handlers receive the params array and may be
 * a closure or a [Controller::class, 'method'] pair (controllers are instantiated
 * per request, which keeps them stateless).
 */
final class Router
{
    /** @var list<array{method:string,regex:string,keys:list<string>,handler:callable|array{class-string,string}}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function put(string $pattern, callable|array $handler): void
    {
        $this->add('PUT', $pattern, $handler);
    }

    public function patch(string $pattern, callable|array $handler): void
    {
        $this->add('PATCH', $pattern, $handler);
    }

    public function delete(string $pattern, callable|array $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable|array $handler): void
    {
        $keys = [];
        $regex = preg_replace_callback('/\{([A-Za-z_][A-Za-z0-9_]*)(\.\.\.)?\}/', static function (array $m) use (&$keys): string {
            $keys[] = $m[1];
            // A trailing ellipsis captures the rest of the path. Media URLs
            // contain nested directories such as public/uploads/team/file.jpg.
            if (($m[2] ?? '') === '...') {
                return '(.+)';
            }
            // Database identifiers are matched as canonical positive integers.
            // A looser pattern would accept "19abc", which PHP's (int) cast
            // silently turns into 19 — serving a record for a URL that is not
            // a record address. Placeholders such as {number}, {path},
            // {resource} and {type} stay free-form.
            if ($m[1] === 'id' || preg_match('/Id$/', $m[1]) === 1) {
                return '([1-9][0-9]*)';
            }
            return '([^/]+)';
        }, $pattern);
        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#',
            'keys' => $keys,
            'handler' => $handler,
        ];
    }

    public function dispatch(): void
    {
        $path = Request::path();
        $method = Request::method();
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            array_shift($matches);
            $params = [];
            foreach ($route['keys'] as $index => $key) {
                $params[$key] = rawurldecode($matches[$index] ?? '');
            }
            $this->invoke($route['handler'], $params);
            return;
        }

        if ($allowed !== []) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            Response::error('Method not allowed for this endpoint.', 405);
        }
        Response::notFound('No API endpoint matches this request.');
    }

    /** @param callable|array{class-string,string} $handler @param array<string,string> $params */
    private function invoke(callable|array $handler, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            if (!class_exists($class)) {
                Response::error('The requested endpoint is unavailable.', 500);
            }
            $controller = new $class();
            if (!method_exists($controller, $method)) {
                Response::error('The requested endpoint is unavailable.', 500);
            }
            $controller->{$method}($params);
            return;
        }
        $handler($params);
    }
}
