<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۸ — Request: درخواست HTTP نوع‌دار (phase 500، presentation).
 *
 * شیء مقدار تغییرناپذیر درخواست + ساخت از متغیرهای سراسری؛
 * مرجع وابستگی کوکی و میدل‌ور گام‌های بعدی.
 */
final class RequestEngine extends AbstractEngine
{
    public function __construct(
        private readonly string $method = 'GET',
        private readonly string $path = '/',
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $headers = [],
    ) {}

    public static function create(string $method, string $path, array $query = [], array $post = [], array $headers = []): self
    {
        return new self(strtoupper($method), '/' . ltrim($path, '/'), $query, $post, array_change_key_case($headers, \CASE_LOWER));
    }

    public static function fromGlobals(): self
    {
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . ltrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', \PHP_URL_PATH) ?: '/', '/'),
            $_GET,
            $_POST,
            array_change_key_case(function_exists('getallheaders') ? (getallheaders() ?: []) : [], \CASE_LOWER),
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, ?string $default = null): ?string
    {
        return isset($this->query[$key]) ? (string) $this->query[$key] : $default;
    }

    public function input(string $key, ?string $default = null): ?string
    {
        return isset($this->post[$key]) ? (string) $this->post[$key] : $default;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return ['method' => $this->method, 'path' => $this->path, 'query' => $this->query, 'post' => $this->post];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.request', version: '0.1.0', name: 'Request', persianName: 'درخواست', layer: 2, phase: 500, group: 'presentation', dependsOn: []);
    }
}
