<?php

declare(strict_types=1);

namespace Tavaan\Engines\Router;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Request\RequestEngine;
use Tavaan\Exception\Http\MethodNotAllowed;
use Tavaan\Exception\Http\NotFound;

/**
 * موتور ۴۱ — Router: مسیریاب امن با پارامتر (phase 530، presentation).
 *
 * مهارها (HIGH/MEDIUM):
 *  - preg_quote اجزای تحتلفی الگو (مثل ./?/# دقیقاً تطبیق می‌خورند — رگرسیون تزریق).
 *  - پارامتر با کلاس منفی‌شدهٔ پیش‌فرض ([^/]+) یا ریجکس سفارشی {id:[0-9]+} (ReDoS-safe).
 *  - ۴۰۴ vs ۴۰۵: مسیر با روش دیگر → MethodNotAllowed؛ مسیر ناشناخته → NotFound.
 *  - accessor routes()/named() برای UrlGenerator (یکتایی جدول نام).
 * وابستگی: [] (متن‌ها تطبیق؛ Request به‌صورت آرگومان روش جریان دارد).
 */
final class RouterEngine extends AbstractEngine
{
    /** @var array<string, Route> */
    private array $routes = [];

    /** @param list<string> $middleware */
    public function add(string $method, string $pattern, string $name, array $middleware = []): void
    {
        $params = [];
        $regex = $this->compile($pattern, $params);
        $this->routes[$name] = new Route(
            method: strtoupper($method),
            pattern: $pattern,
            compiledRegex: $regex,
            params: $params,
            name: $name,
            middleware: $middleware,
        );
    }

    public function get(string $pattern, string $name, array $middleware = []): void
    {
        $this->add('GET', $pattern, $name, $middleware);
    }

    public function post(string $pattern, string $name, array $middleware = []): void
    {
        $this->add('POST', $pattern, $name, $middleware);
    }

    public function put(string $pattern, string $name, array $middleware = []): void
    {
        $this->add('PUT', $pattern, $name, $middleware);
    }

    public function patch(string $pattern, string $name, array $middleware = []): void
    {
        $this->add('PATCH', $pattern, $name, $middleware);
    }

    public function delete(string $pattern, string $name, array $middleware = []): void
    {
        $this->add('DELETE', $pattern, $name, $middleware);
    }

    /** گروه‌بندی مسیرها با پیشوند. */
    public function group(string $prefix, callable $callback): void
    {
        $callback = \Closure::fromCallable($callback);
        $add = function (string $method, string $pattern, string $name, array $mw = []) use ($prefix): void {
            $this->add($method, rtrim($prefix, '/') . '/' . ltrim($pattern, '/'), $name, $mw);
        };
        $callback($add);
    }

    /** @return array{name:string, params:array<string, string>, pattern:string, middleware:list<string>}|null */
    public function match(string $method, string $path): ?array
    {
        $method = strtoupper($method);
        foreach ($this->routes as $route) {
            if ($route->method !== $method) {
                continue;
            }
            if (preg_match($route->compiledRegex, $path, $m) === 1) {
                array_shift($m);
                return [
                    'name' => $route->name,
                    'params' => $this->bindParams($route, $m),
                    'pattern' => $route->pattern,
                    'middleware' => $route->middleware,
                ];
            }
        }

        return null;
    }

    /** اجبار: ۴۰۵ اگر مسیر با روش دیگر دارد؛ ۴۰۴ اگر ناشناخته. */
    public function dispatch(string $method, string $path): array
    {
        $match = $this->match($method, $path);
        if ($match !== null) {
            return $match;
        }
        if ($this->pathMatchesAnyMethod($path)) {
            MethodNotAllowed::raise('روش مجاز نیست — method not allowed: ' . strtoupper($method) . ' ' . $path, ['method' => $method, 'path' => $path]);
        }
        NotFound::raise('مسیر یافت نشد — not found: ' . strtoupper($method) . ' ' . $path, ['method' => $method, 'path' => $path]);
    }

    /** راحتی: خواندن method/path از Request. */
    public function dispatchRequest(RequestEngine $request): array
    {
        return $this->dispatch($request->method(), $request->path());
    }

    /** @return list<Route> */
    public function routes(): array
    {
        return array_values($this->routes);
    }

    public function named(string $name): ?Route
    {
        return $this->routes[$name] ?? null;
    }

    public function routeCount(): int
    {
        return count($this->routes);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.router',
            version: '0.1.0',
            name: 'Router',
            persianName: 'مسیریاب',
            layer: 2,
            phase: 530,
            group: 'presentation',
            dependsOn: [],
        );
    }

    // --- کمپایل/کمکی (private) ---

    /** کامپایل الگو با preg_quote اجزای تحتلفی + پارامتر با کلاس منفی‌شده. */
    private function compile(string $pattern, array &$params): string
    {
        $params = [];
        $regex = '';
        $offset = 0;
        if (preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}/', $pattern, $m, \PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $i => $full) {
                [$token, $pos] = $full;
                $regex .= preg_quote(substr($pattern, $offset, $pos - $offset), '#');
                $params[] = $m[1][$i][0];
                $custom = $m[2][$i][0];
                $regex .= '(' . ($custom !== '' ? $custom : '[^/]+') . ')';
                $offset = $pos + strlen($token);
            }
        }
        $regex .= preg_quote(substr($pattern, $offset), '#');

        return '#^' . $regex . '$#';
    }

    /** @param list<string> $captures @return array<string, string> */
    private function bindParams(Route $route, array $captures): array
    {
        $params = [];
        foreach ($route->params as $i => $name) {
            $params[$name] = isset($captures[$i]) ? urldecode($captures[$i]) : '';
        }

        return $params;
    }

    /** آیا مسیر با روشی هرچند مطابقت دارد؟ (برای تمایز ۴۰۵). */
    private function pathMatchesAnyMethod(string $path): bool
    {
        foreach ($this->routes as $route) {
            if (preg_match($route->compiledRegex, $path) === 1) {
                return true;
            }
        }

        return false;
    }
}
