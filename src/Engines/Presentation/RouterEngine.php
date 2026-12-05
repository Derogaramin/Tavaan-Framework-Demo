<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۴۱ — Router: مسیریاب با پارامتر (phase 530، presentation).
 *
 * '/users/{id}' → پارامتر نوع‌دار رشته‌ای؛ مسیر ناموجود = استثنای Runtime.
 * وابستگی: engine.request.
 */
final class RouterEngine extends AbstractEngine
{
    /** @var array<string, array{pattern:string, params:list<string>, name:string}> */
    private array $routes = [];

    public function add(string $method, string $pattern, string $name): void
    {
        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$params): string {
            $params[] = $m[1];

            return '([^/]+)';
        }, $pattern) ?? $pattern;
        $this->routes[strtoupper($method) . ' ' . $pattern] = ['pattern' => $regex, 'params' => $params, 'name' => $name, 'original' => $pattern, 'method' => strtoupper($method)];
    }

    /** @return array{name:string, params:array<string, string>}|null */
    public function match(string $method, string $path): ?array
    {
        $method = strtoupper($method);
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match('#^' . $route['pattern'] . '$#', $path, $m) === 1) {
                array_shift($m);
                $params = [];
                foreach ($route['params'] as $i => $paramName) {
                    $params[$paramName] = urldecode($m[$i] ?? '');
                }

                return ['name' => $route['name'], 'params' => $params, 'pattern' => $route['original'] ?? $route['name']];
            }
        }

        return null;
    }

    /** اجبار؛ مسیر ناموجود = استثنای Runtime (بدون silent failure). */
    public function dispatch(string $method, string $path): array
    {
        $match = $this->match($method, $path);
        if ($match === null) {
            \Tavaan\Exception\RuntimeException::raise(
                'مسیر یافت نشد — route not found: ' . strtoupper($method) . ' ' . $path,
                ['method' => $method, 'path' => $path],
            );
        }

        return $match;
    }

    public function routeCount(): int
    {
        return count($this->routes);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.router', version: '0.1.0', name: 'Router', persianName: 'مسیریاب', layer: 2, phase: 530, group: 'presentation', dependsOn: ['engine.request']);
    }
}
