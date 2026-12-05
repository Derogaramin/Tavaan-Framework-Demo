<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۴۰ — Middleware: خط لوله (phase 520، presentation).
 *
 * اجرای زنجیره‌ای: هر میان‌افزار fn(payload, next) → نتیجه؛ ترتیب قطعی.
 * وابستگی: engine.request، engine.response.
 */
final class MiddlewareEngine extends AbstractEngine
{
    /** @param list<callable> $middlewares @param mixed $payload */
    public function pipeline(array $middlewares, callable $core, mixed $payload = null): mixed
    {
        $next = function (mixed $data) use ($core): mixed {
            return $core($data);
        };
        foreach (array_reverse($middlewares) as $middleware) {
            $inner = $next;
            $next = static function (mixed $data) use ($middleware, $inner): mixed {
                return $middleware($data, $inner);
            };
        }

        return $next($payload);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.middleware', version: '0.1.0', name: 'Middleware', persianName: 'میان‌افزار', layer: 2, phase: 520, group: 'presentation', dependsOn: ['engine.request', 'engine.response']);
    }
}
