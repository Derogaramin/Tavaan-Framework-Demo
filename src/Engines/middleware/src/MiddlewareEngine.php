<?php

declare(strict_types=1);

namespace Tavaan\Engines\Middleware;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Request\RequestEngine;
use Tavaan\Engines\Response\ResponseEngine;

/**
 * موتور ۴۰ — Middleware: خط لوله ترکیب‌گر (phase 520، presentation).
 *
 * Primitive عمومی: pipeline(middlewares, core, payload) — هر میان‌افزار قرارداد
 *   fn(mixed $payload, callable $next): mixed  (الگوی پیازی، ترتیب قطعی).
 * سطح HTTP نوع‌دار: handleRequest(Request, middlewares, core: Request→Response) → Response.
 * وابستگی: [] (ترکیب‌گر بی‌حالت؛ Request/Response آرگومان‌های هر درخواست‌اند).
 */
final class MiddlewareEngine extends AbstractEngine
{
    /** @param list<callable> $middlewares @param mixed $payload */
    public function pipeline(array $middlewares, callable $core, mixed $payload = null): mixed
    {
        return (new MiddlewarePipe($middlewares, $core))->handle($payload);
    }

    /**
     * سطح HTTP نوع‌دار: $core از نوع callable(RequestEngine): ResponseEngine؛
     * هر میان‌افزار fn(RequestEngine, callable(RequestEngine): ResponseEngine): ResponseEngine.
     *
     * @param list<callable> $middlewares
     */
    public function handleRequest(RequestEngine $request, array $middlewares, callable $core): ResponseEngine
    {
        $result = $this->pipeline($middlewares, $core, $request);
        if (!$result instanceof ResponseEngine) {
            $result = new ResponseEngine(500, 'میان‌افزار خروجی پاسخ نیست — middleware returned non-response');
        }

        return $result;
    }

    /**
     * @param list<callable> $middlewares
     */
    public function pipelineSafe(array $middlewares, callable $core, mixed $payload = null): mixed
    {
        $wrapped = array_map(static function (callable $mw): callable {
            return static function (mixed $data, callable $next) use ($mw): mixed {
                try {
                    return $mw($data, $next);
                } catch (\Throwable $e) {
                    return new ResponseEngine(500, 'خطای میان‌افزار — middleware error: ' . $e->getMessage());
                }
            };
        }, $middlewares);

        return $this->pipeline($wrapped, $core, $payload);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.middleware',
            version: '0.1.0',
            name: 'Middleware',
            persianName: 'میان‌افزار',
            layer: 2,
            phase: 520,
            group: 'presentation',
            dependsOn: [],
        );
    }
}
