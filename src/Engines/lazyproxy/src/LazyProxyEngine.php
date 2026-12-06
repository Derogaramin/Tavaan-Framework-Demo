<?php

declare(strict_types=1);

namespace Tavaan\Engines\LazyProxy;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۱۰ — Lazy Proxy: کارخانهٔ پروکسی تنبل (phase 320، orm).
 *
 * proxy(callable) یک LazyProxy واقعی برمی‌گرداند (کلاس مستخرج) با __debugInfo بدون
 * نشت، شمارندهٔ عمق بازگشت، و هدف null با خطای صریح. خود موتور پوششی خالص روی
 * Closure است — وابستگی boot ندارد.
 *
 * dependsOn: [] (was [engine.relationship-manager] — استفاده‌نشده بود؛ پروکسی تنبل
 * مستقل است و فقط Closure را می‌پوشاند).
 */
final class LazyProxyEngine extends AbstractEngine
{
    public function proxy(callable $loader): LazyProxy
    {
        $closure = $loader instanceof \Closure ? $loader : \Closure::fromCallable($loader);

        return new LazyProxy($closure);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.lazy-proxy', version: '0.1.0', name: 'Lazy Proxy', persianName: 'پروکسی تنبل', layer: 2, phase: 320, group: 'orm', dependsOn: []);
    }
}
