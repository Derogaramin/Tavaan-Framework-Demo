<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

/**
 * شیء مقدار نتیجهٔ کامپایل پیش‌بارگذاری — تغییرناپذیر.
 *
 * per-file ok/fail + شمارش کامایل‌موفق. فایل مفقود → ok=false (others still
 * compile)؛ خطای کامپایل → ok=false با error.
 *
 * @param list<array{class:string, file:string, ok:bool, error:string}> $entries
 */
final readonly class PreloadResult
{
    public function __construct(
        public array $entries,
        public int $compiledCount,
    ) {
    }

    public function failedCount(): int
    {
        return count(array_filter($this->entries, static fn (array $e): bool => !$e['ok']));
    }

    public function isOk(): bool
    {
        return $this->failedCount() === 0;
    }
}
