<?php

declare(strict_types=1);

namespace MedCare\Http;

/**
 * Exact-path router (replaces CakePHP app/Config/routes.php).
 */
final class Router
{
    /** @var array<string, array<string, callable(Request): Response>> path => method => handler */
    private array $routes = [];

    /** @param callable(Request): Response $handler */
    public function get(string $path, callable $handler): void
    {
        $this->map(['GET'], $path, $handler);
    }

    /** @param callable(Request): Response $handler */
    public function post(string $path, callable $handler): void
    {
        $this->map(['POST'], $path, $handler);
    }

    /**
     * @param list<string>                 $methods
     * @param callable(Request): Response  $handler
     */
    public function map(array $methods, string $path, callable $handler): void
    {
        $path = Request::normalisePath($path);
        foreach ($methods as $method) {
            $this->routes[$path][strtoupper($method)] = $handler;
        }
    }

    public function dispatch(Request $request): Response
    {
        $byMethod = $this->routes[$request->path()] ?? null;
        if ($byMethod === null) {
            return Response::text('404 Not Found', 404);
        }

        $method = $request->method() === 'HEAD' ? 'GET' : $request->method();
        $handler = $byMethod[$method] ?? null;
        if ($handler === null) {
            return new Response('405 Method Not Allowed', 405, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Allow'        => implode(', ', array_keys($byMethod)),
            ]);
        }

        return $handler($request);
    }
}
