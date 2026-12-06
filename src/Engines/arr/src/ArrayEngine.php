<?php

declare(strict_types=1);

namespace Tavaan\Engines\Arr;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور 53 — Array: آرایه (group utility، phase 160).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown
 * از طریق AbstractEngine. مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class ArrayEngine extends AbstractEngine
{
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
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }

    // ==== منطق کاربردی آرایه (کلید نقطه‌دار) ====

    /** @param array<string, mixed> $array */
    public static function dotGet(array $array, string $key, mixed $default = null): mixed
    {
        return self::traverse($array, $key, $default);
    }

    /** @param array<string, mixed> $array */
    public static function dotHas(array $array, string $key): bool
    {
        return self::traverse($array, $key, self::notFoundSentinel()) !== self::notFoundSentinel();
    }

    /** @param array<string, mixed> $array */
    public static function first(array $array): mixed
    {
        if ($array === []) {
            return null;
        }
        $copy = $array;

        return reset($copy);
    }

    /** @param array<string, mixed> $array */
    public static function last(array $array): mixed
    {
        if ($array === []) {
            return null;
        }
        $copy = $array;

        return end($copy);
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

    /**
     * پیمایش کلید نقطه‌دار مشترک میان dotGet و dotHas.
     * در صورت نبود، مقدار $notFound بازگردانده می‌شود (sentinel برای dotHas، default برای dotGet).
     *
     * @param array<string, mixed> $array
     */
    private static function traverse(array $array, string $key, mixed $notFound): mixed
    {
        $node = $array;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                return $notFound;
            }
            $node = $node[$segment];
        }

        return $node;
    }

    /** sentinel یکتا برای تمایز «پیدا نشد» از مقدار null در dotHas. */
    private static function notFoundSentinel(): object
    {
        static $sentinel = null;

        return $sentinel ??= new \stdClass();
    }
}
