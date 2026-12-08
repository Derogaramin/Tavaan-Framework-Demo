<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler;

/**
 * تجمیع پروفایلر — شیء مقدار تغییرناپذیر (موتور ۹۳).
 *
 * آمار یک برچسب در چند چرخهٔ start/stop: count، totalMs، avgMs، minMs، maxMs.
 * برای گزارش پهنای زمانی هر بخش.
 */
final readonly class Aggregate
{
    public function __construct(
        public string $label,
        public int $count,
        public float $totalMs,
        public float $avgMs,
        public float $minMs,
        public float $maxMs,
    ) {}
}
