<?php

declare(strict_types=1);

namespace Tavaan\Engines\LazyProxy;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۱۰ — Lazy Proxy: پروکسی تنبل (phase 320، orm).
 *
 * بارگذاری واقعی فقط در نخستین دسترسی؛ بدون silent failure.
 */
final class LazyProxyEngine extends AbstractEngine
{
    public function proxy(callable $loader): object
    {
        return new class($loader) {
            private ?object $target = null;
            private bool $loaded = false;

            public function __construct(private readonly \Closure $loader)
            {
            }

            public function __get(string $name): mixed
            {
                return $this->load()->{$name};
            }

            public function __call(string $method, array $args): mixed
            {
                return $this->load()->{$method}(...$args);
            }

            public function load(): object
            {
                if (!$this->loaded) {
                    $this->target = ($this->loader)();
                    if (!$this->target instanceof \stdClass && $this->target === null) {
                        \Tavaan\Exception\Infrastructure\Hydration::raise('بارگذاری تنبل شکست خورد — lazy load failed', []);
                    }
                    $this->loaded = true;
                }

                return $this->target ?? new \stdClass();
            }

            public function isLoaded(): bool
            {
                return $this->loaded;
            }
        };
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.lazy-proxy', version: '0.1.0', name: 'Lazy Proxy', persianName: 'پروکسی تنبل', layer: 2, phase: 320, group: 'orm', dependsOn: ['engine.relationship-manager']);
    }
}
