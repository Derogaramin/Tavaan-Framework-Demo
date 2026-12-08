<?php

declare(strict_types=1);

namespace Tavaan\Engines\UrlGenerator;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Router\Route;
use Tavaan\Engines\Router\RouterEngine;
use Tavaan\Exception\Http\MissingRouteParams;
use Tavaan\Exception\Http\UnknownRoute;
use Tavaan\Exception\Http\UnknownRouteParam;

/**
 * موتور ۱۰۱ — URL Generator: تولید نشانی مسیر نام‌دار (phase 535، presentation).
 *
 * HIGH: registerRoute حذف شد — جدول نام دومی نیست؛ الگو و پارامترها از Router خوانده
 * می‌شوند (named()/routes()) تا اصطکاک اصلاح شود. route() پارامترها را intersect
 * می‌کند، هر مقدار rawurlencode می‌شود (ضد تزریق مسیر)، پارامتر ناقص → MissingRouteParams،
 * نام ناشناخته → UnknownRoute، پارامتر اضافه → UnknownRouteParam.
 * وابستگی: engine.router (real DI).
 */
final class UrlGeneratorEngine extends AbstractEngine
{
    public function __construct(private readonly RouterEngine $router)
    {
    }

    /** @param array<string, string|int> $params */
    public function route(string $name, array $params = []): string
    {
        $route = $this->router->named($name);
        if ($route === null) {
            UnknownRoute::raise('مسیر نام‌دار نیست — unknown route name: ' . $name, ['name' => $name]);
        }

        return $this->buildPath($route, $params);
    }

    /** نشانی نسبی + query string. @param array<string, string|int|float> $query */
    public function to(string $path, array $query = []): string
    {
        $url = '/' . ltrim($path, '/');
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        return $url;
    }

    /** نشانی مطلق (scheme+host) بدون تزریق میزبان خارجی. @param array<string, string|int> $params */
    public function absolute(string $name, array $params = [], ?string $host = null): string
    {
        $path = $this->route($name, $params);
        $scheme = $this->scheme();
        $host = $this->safeHost($host);

        return $scheme . '://' . $host . $path;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.url-generator',
            version: '0.1.0',
            name: 'URL Generator',
            persianName: 'مولد نشانی',
            layer: 2,
            phase: 535,
            group: 'presentation',
            dependsOn: ['engine.router'],
        );
    }

    // --- کمکی (private) ---

    /** ساخت مسیر از الگو با جایگزینی پارامترها + بازبینی کامل/اضافی. @param array<string, string|int> $params */
    private function buildPath(Route $route, array $params): string
    {
        $url = $route->pattern;
        $declared = $route->params;
        $filled = [];
        foreach ($declared as $name) {
            if (!array_key_exists($name, $params)) {
                MissingRouteParams::raise('پارامتر مسیر ناقص — missing route param: ' . $name . ' in ' . $route->pattern, ['missing' => $name, 'pattern' => $route->pattern]);
            }
            $url = str_replace('{' . $name . '}', rawurlencode((string) $params[$name]), $url);
            $filled[] = $name;
        }
        $extra = array_diff(array_keys($params), $filled);
        if ($extra !== []) {
            UnknownRouteParam::raise('پارامتر مسیر ناشناخته — unknown route param: ' . implode(',', $extra), ['extra' => $extra]);
        }

        return $url;
    }

    /** scheme امن (https اگر درخواست امن، وگرنه http). */
    private function scheme(): string
    {
        $https = $_SERVER['HTTPS'] ?? '';
        $isSecure = $https !== '' && strtolower((string) $https) !== 'off';

        return $isSecure ? 'https' : 'http';
    }

    /** میزبان امن: از آرگومان یا HTTP_HOST؛ بدون تزریق (حذف کاراکترهای غیرمجاز). */
    private function safeHost(?string $host): string
    {
        $candidate = $host ?? (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        // فقط میزبان/پورت مجاز؛ رد scheme/مسیر تزریقی.
        $parsed = parse_url('//' . $candidate, \PHP_URL_HOST);

        return is_string($parsed) && $parsed !== '' ? $parsed : 'localhost';
    }
}
