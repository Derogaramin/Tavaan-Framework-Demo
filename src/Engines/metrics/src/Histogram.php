<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics;

/**
 * هیستوگرام سنجه — شیء مقدار تغییرناپذیر (موتور ۳۴).
 *
 * باکت‌های مرزی (آستانه‌ها) + شمارش هر باکت + مجموع + تعداد. برای محاسبهٔ
 * صدک‌ها (p50/p90/p99) در snapshot. باکت‌ها صعودی مرتب می‌شوند.
 *
 * @param list<float> $boundaries باکت‌های مرزی (مثلاً [5,10,25,50,100,250,500,1000])
 * @param list<int> $counts شمارش هر باکت (طول = boundaries+1؛ آخرین = سرریز)
 */
final readonly class Histogram
{
    /**
     * @param list<float> $boundaries
     */
    public function __construct(
        public array $boundaries,
        public array $counts,
        public float $sum,
        public int $count,
    ) {}

    /**
     * @param list<float> $boundaries
     */
    public static function empty(array $boundaries): self
    {
        $sorted = $boundaries;
        sort($sorted);
        $counts = array_fill(0, count($sorted) + 1, 0);

        return new self($sorted, $counts, 0.0, 0);
    }

    /** ضبط یک مقدار در باکت مناسب. @return self نمونهٔ جدید ( تغییرناپذیر) */
    public function record(float $value): self
    {
        $counts = $this->counts;
        $idx = $this->bucketIndex($value);
        $counts[$idx]++;
        return new self($this->boundaries, $counts, $this->sum + $value, $this->count + 1);
    }

    /** صدک تقریبی (p50/p90/p99) بر اساس باکت‌ها — رند به ۳ رقم. */
    public function quantile(float $q): float
    {
        if ($this->count === 0) {
            return 0.0;
        }
        $target = $this->count * $q;
        $cum = 0;
        foreach ($this->boundaries as $i => $boundary) {
            $cum += $this->counts[$i];
            if ($cum >= $target) {
                return round($boundary, 3);
            }
        }

        $last = $this->boundaries[count($this->boundaries) - 1] ?? 0.0;
        return round($last, 3);
    }

    private function bucketIndex(float $value): int
    {
        foreach ($this->boundaries as $i => $boundary) {
            if ($value <= $boundary) {
                return $i;
            }
        }

        return count($this->boundaries); // باکت سرریز
    }
}
