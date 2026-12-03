<?php

declare(strict_types=1);

namespace MedCare\Http;

/**
 * Immutable HTTP request. The only place (with public/index.php) that reads superglobals.
 */
final class Request
{
    /**
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed> $post
     * @param array<array-key, mixed> $server
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $server = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri  = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $path = parse_url($uri, PHP_URL_PATH);

        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
            ? $_SERVER['REQUEST_METHOD']
            : 'GET';

        return new self(
            strtoupper($method),
            self::normalisePath(is_string($path) ? $path : '/'),
            $_GET,
            $_POST,
            $_SERVER
        );
    }

    public static function normalisePath(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '/index.php' ? '/' : $path;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /** Query-string value as a string ('' when missing or not a scalar, so no "Undefined array key"). */
    public function query(string $key, string $default = ''): string
    {
        return self::scalar($this->query, $key, $default);
    }

    /** POST body value as a string ('' when missing or not a scalar). */
    public function post(string $key, string $default = ''): string
    {
        return self::scalar($this->post, $key, $default);
    }

    public function clientIp(): string
    {
        $ip = $this->server['REMOTE_ADDR'] ?? '';

        return is_string($ip) ? $ip : '';
    }

    public function isHttps(): bool
    {
        $https = $this->server['HTTPS'] ?? '';

        return is_string($https) && $https !== '' && strtolower($https) !== 'off';
    }

    /** @param array<array-key, mixed> $source */
    private static function scalar(array $source, string $key, string $default): string
    {
        $value = $source[$key] ?? null;

        return is_scalar($value) ? trim((string) $value) : $default;
    }
}
