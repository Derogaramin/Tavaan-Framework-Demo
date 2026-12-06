<?php

declare(strict_types=1);

namespace Tavaan\Engines\MemoryCacheDriver;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۶۶ — درایور کش حافظه (Memory Cache Driver، volatile).
 *
 * نکتهٔ صداقت بقا: درون‌حافظه‌ای (آرایهٔ PHP)؛ survival از vital به non-vital
 * اصلاح شد زیرا وضعیت فرّار است و پس از پایان فرایند بازمانده نمی‌شود.
 *
 * ذخیرهٔ درون‌حافظه‌ای با TTL و انقضای تنزلانه. معنای TTL: TTL <= 0 یعنی
 * «بلافاصله منقضی» (PSR-16) → از ذخیره صرف‌نظر می‌شود؛ TTL > 0 → زمان‌دار.
 * get تک‌گذره است (محاسبهٔ انقضا در همان خوانش). سقف maxItems (پیش‌فرض
 * ۱۰۰۰۰) — تجاوز → حذف قدیمی‌ترین بر اساس expires سپس ترتیب درج. gc()
 * پاکسازی پیش‌دستانهٔ آیتم‌های منقضی‌شده.
 * group cache، phase 640، layer 1، profile shared+full، survival non-vital، swappable true.
 * وابستگی: engine.cache (درایورِ نمایهٔ Cache).
 */
final class MemoryCacheDriverEngine extends AbstractEngine implements CacheDriverContract
{
    /**
     * @var array<string, array{value:mixed, expires:int, inserted:int}>
     */
    private array $items = [];

    private int $insertSeq = 0;

    public function __construct(
        public readonly int $maxItems = 10000,
    ) {
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        // PSR-16: TTL <= 0 یعنی منقضی فوری → از ذخیره صرف‌نظر.
        if ($ttlSeconds <= 0) {
            unset($this->items[$key]);

            return;
        }
        if (count($this->items) >= $this->maxItems && !isset($this->items[$key])) {
            $this->evictOne();
        }
        $this->items[$key] = [
            'value' => $value,
            'expires' => time() + $ttlSeconds,
            'inserted' => ++$this->insertSeq,
        ];
    }

    public function get(string $key): mixed
    {
        // تک‌گذره: محاسبهٔ انقضا در همان خوانش (بدون فراخوانی مجزای has).
        if (!isset($this->items[$key])) {
            return null;
        }
        if ($this->items[$key]['expires'] < time()) {
            unset($this->items[$key]);

            return null;
        }

        return $this->items[$key]['value'];
    }

    public function has(string $key): bool
    {
        // تک‌گذره: حضور + تازگی در همان بررسی (انقضا در همین محل پاک می‌شود).
        if (!isset($this->items[$key])) {
            return false;
        }
        if ($this->items[$key]['expires'] < time()) {
            unset($this->items[$key]);

            return false;
        }

        return true;
    }

    public function delete(string $key): void
    {
        unset($this->items[$key]);
    }

    public function flush(): void
    {
        $this->items = [];
        $this->insertSeq = 0;
    }

    /** پاکسازی پیش‌دستانهٔ آیتم‌های منقضی‌شده. */
    public function gc(): int
    {
        $now = time();
        $removed = 0;
        foreach ($this->items as $key => $entry) {
            if ($entry['expires'] < $now) {
                unset($this->items[$key]);
                $removed++;
            }
        }

        return $removed;
    }

    /** حذف قدیمی‌ترین: کمترین expires، سپس کمترین ترتیب درج. */
    private function evictOne(): void
    {
        $oldestKey = null;
        $oldestScore = null;
        foreach ($this->items as $key => $entry) {
            $score = [$entry['expires'], $entry['inserted']];
            if ($oldestScore === null || $score < $oldestScore) {
                $oldestScore = $score;
                $oldestKey = $key;
            }
        }
        if ($oldestKey !== null) {
            unset($this->items[$oldestKey]);
        }
    }

    protected function isHealthyCheck(): bool
    {
        return is_array($this->items);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cache.memory',
            version: '0.1.0',
            name: 'Memory Cache Driver',
            persianName: 'درایور کش حافظه',
            contract: 'EngineContract',
            layer: 1,
            phase: 640,
            group: 'cache',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.cache'],
            swappable: true,
            minImplementations: 1,
        );
    }
}
