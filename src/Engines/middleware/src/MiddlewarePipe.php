<?php

declare(strict_types=1);

namespace Tavaan\Engines\Middleware;

/**
 * خط لولهٔ میان‌افزار — شیء مقدار تغییرناپذیر (موتور ۴۰).
 *
 * بسته‌بندی فهرست میان‌افزارها + هسته برای دست‌گذاری امن. هر میان‌افزار قرارداد:
 *   fn(mixed $payload, callable $next): mixed
 * که $next(mixed): mixed را فراخوانی می‌کند (الگوی پیازی).
 *
 * @param list<callable> $middlewares
 */
final readonly class MiddlewarePipe
{
    /**
     * @param list<callable> $middlewares
     */
    public function __construct(
        public array $middlewares,
        public mixed $core,
    ) {
    }

    /** اجرای خط لوله روی payload (ترتیب قطعی پیازی). */
    public function handle(mixed $payload): mixed
    {
        $next = function (mixed $data): mixed {
            $core = $this->core;

            return $core($data);
        };
        foreach (array_reverse($this->middlewares) as $middleware) {
            $inner = $next;
            $next = static function (mixed $data) use ($middleware, $inner): mixed {
                return $middleware($data, $inner);
            };
        }

        return $next($payload);
    }
}
