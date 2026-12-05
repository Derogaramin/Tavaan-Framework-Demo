<?php

declare(strict_types=1);

namespace Tavaan\Engines\Utility;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;

/**
 * موتور 53 — Array: آرایه (group utility، phase 160).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown.
 * مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class ArrayEngine implements EngineContract
{
    private string $state = LifecycleContract::STATE_NEW;

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.array',
            version: '0.1.0',
            name: 'Array',
            persianName: 'آرایه',
            contract: 'EngineContract',
            layer: 0,
            phase: 160,
            group: 'utility',
            dependsOn: [],
        );
    }

    // ==== منطق کاربردی آرایه (کلید نقطه‌دار) ====

    /** @param array<string, mixed> $array */
    public static function dotGet(array $array, string $key, mixed $default = null): mixed
    {
        $node = $array;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                return $default;
            }
            $node = $node[$segment];
        }

        return $node;
    }

    /** @param array<string, mixed> $array */
    public static function dotHas(array $array, string $key): bool
    {
        $node = $array;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                return false;
            }
            $node = $node[$segment];
        }

        return true;
    }

    /** @param array<string, mixed> $array */
    public static function first(array $array): mixed
    {
        return $array === [] ? null : array_values($array)[0];
    }

    /** @param array<string, mixed> $array */
    public static function last(array $array): mixed
    {
        return $array === [] ? null : array_values($array)[count($array) - 1];
    }

    /** فقط کلیدهای مجاز. @param array<string, mixed> $array @param list<string> $keys */
    public static function only(array $array, array $keys): array
    {
        return array_intersect_key($array, array_flip($keys));
    }

    /** حذف کلیدها. @param array<string, mixed> $array @param list<string> $keys */
    public static function except(array $array, array $keys): array
    {
        return array_diff_key($array, array_flip($keys));
    }
}
