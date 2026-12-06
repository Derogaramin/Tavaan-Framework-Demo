<?php

declare(strict_types=1);

namespace Tavaan\Engines\IdentityMap;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Infrastructure\IdentityMap as IdentityMapConflict;

/**
 * موتور ۱۰۷ — Identity Map: یکتایی نمونه با سقف LRU (phase 290، orm).
 *
 * بازنویسی: هر کلید (table:id) فقط یک نمونه؛ تضاد → IdentityMap exception.
 *  - CAP=10000 با حلقهٔ LRU: هر دسترسی زمان‌بندی می‌شود؛ هنگام عبور از CAP، قدیمی‌ترین
 *    ورودی‌ها تا بازگشت به سقف اخراج می‌شوند (جلوگیری از رشد نامحدود حافظه).
 *  - set() بر نمونهٔ متفاوت با کلید یکسان تضاد را رد می‌کند (رفتار DDD صحیح).
 *  - evict/invalidate/has افزوده شد؛ remove نام مستعار evict است.
 *
 * dependsOn: [] (was [engine.orm-core] — استفاده‌نشده بود؛ نقشهٔ هویت مستقل است).
 */
final class IdentityMapEngine extends AbstractEngine
{
    /** بیشینهٔ ورودی‌ها پیش از اخراج LRU. */
    public const CAP = 10000;

    /** @var array<string, object> */
    private array $map = [];

    /** @var array<string, int> کلید → ساعت دسترسی (LRU) */
    private array $access = [];

    private int $clock = 0;

    public function get(string $table, int $id): ?object
    {
        $key = $this->key($table, $id);
        if (!isset($this->map[$key])) {
            return null;
        }
        $this->access[$key] = ++$this->clock;

        return $this->map[$key];
    }

    public function set(string $table, int $id, object $entity): void
    {
        $key = $this->key($table, $id);
        if (isset($this->map[$key]) && $this->map[$key] !== $entity) {
            IdentityMapConflict::raise(
                'نمونهٔ متفاوت برای کلید یکتا — identity conflict',
                ['key' => $key],
            );
        }
        $this->map[$key] = $entity;
        $this->access[$key] = ++$this->clock;
        $this->evictIfOverCap();
    }

    public function has(string $table, int $id): bool
    {
        return isset($this->map[$this->key($table, $id)]);
    }

    public function remove(string $table, int $id): void
    {
        $this->evict($table, $id);
    }

    public function evict(string $table, int $id): void
    {
        $key = $this->key($table, $id);
        unset($this->map[$key], $this->access[$key]);
    }

    public function invalidate(string $table, int $id): void
    {
        $this->evict($table, $id);
    }

    public function count(): int
    {
        return count($this->map);
    }

    public function clear(): void
    {
        $this->map = [];
        $this->access = [];
        $this->clock = 0;
    }

    private function key(string $table, int $id): string
    {
        return $table . ':' . $id;
    }

    private function evictIfOverCap(): void
    {
        if (count($this->map) <= self::CAP) {
            return;
        }
        asort($this->access);
        $evictCount = count($this->map) - self::CAP;
        $i = 0;
        foreach (array_keys($this->access) as $key) {
            unset($this->map[$key], $this->access[$key]);
            if (++$i >= $evictCount) {
                break;
            }
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.identity-map', version: '0.1.0', name: 'Identity Map', persianName: 'نقشهٔ هویت', layer: 2, phase: 290, group: 'orm', dependsOn: []);
    }
}
