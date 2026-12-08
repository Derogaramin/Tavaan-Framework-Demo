<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\CacheEngine;

/**
 * موتور ۳۴ — Metrics: سنجه‌ها (phase 460، observability).
 *
 * گروه ۹ رفع HIGH phantom dep: CacheEngine اکنون واقعی است. وقتی تزریق‌شود،
 * شمارنده‌ها از طریق cache توزیع‌شدهpersist می‌شوند (دو نمونه با کش مشترک →
 * شمارش همگرا)؛ بدون کش، درون‌حافظه‌ای.
 *
 * بسط: برچسب/لیبل (Tags با اعتبارسنجی + رد PII)، هیستوگرام (باکت‌های قابل‌پیکربندی
 * + p50/p90/p99)، پنجرهٔ سرخوردن برای timingها (سقف ۱۰۰۰)، پاکسازی نام سنجه
 * (`[a-zA-Z0-9_:]`، ≤۱۲۸). بدون silent failure.
 *
 * وابستگی: engine.cache (اکنون واقعی).
 */
final class MetricsEngine extends AbstractEngine
{
    private const TIMING_CAP = 1000;
    private const NAME_PATTERN = '/^[a-zA-Z0-9_:.]{1,128}$/';
    private const COUNTER_PREFIX = 'metric:counter:';

    /** @var array<string, int|float> شمارنده‌های درون‌حافظه‌ای (فقط بدون Cache) */
    private array $counters = [];

    /** @var list<string> نام شمارنده‌های دیده‌شده (برای snapshot با Cache) */
    private array $counterNames = [];

    /** @var array<string, int|float> */
    private array $gauges = [];

    /** @var array<string, list<float>> */
    private array $timings = [];

    /** @var array<string, Histogram> */
    private array $histograms = [];

    /** @var array<string, list<float>> باکت‌های هر هیستوگرام */
    private array $histogramBuckets = [];

    public function __construct(
        private readonly ?CacheEngine $cache = null,
        private readonly ?\Tavaan\Engines\Clock\ClockEngine $clock = null,
    ) {}

    public function increment(string $name, int|float $by = 1, ?Tags $tags = null): void
    {
        $this->assertName($name);
        if (!in_array($name, $this->counterNames, true)) {
            $this->counterNames[] = $name;
        }
        if ($this->cache !== null) {
            $key = self::COUNTER_PREFIX . $name . ($tags?->signature() ?? '');
            $current = $this->cache->get($key, 0);
            $this->cache->set($key, (is_numeric($current) ? $current : 0) + $by);
            return;
        }
        $this->counters[$name] = ($this->counters[$name] ?? 0) + $by;
    }

    public function gauge(string $name, int|float $value, ?Tags $tags = null): void
    {
        $this->assertName($name);
        $this->gauges[$name] = $value;
    }

    public function timing(string $name, float $milliseconds, ?Tags $tags = null): void
    {
        $this->assertName($name);
        $this->timings[$name][] = $milliseconds;
        if (count($this->timings[$name]) > self::TIMING_CAP) {
            array_shift($this->timings[$name]);
        }
    }

    /**
     * @param list<float> $buckets باکت‌های مرزی هیستوگرام
     */
    public function histogram(string $name, float $value, array $buckets = [5, 10, 25, 50, 100, 250, 500, 1000]): void
    {
        $this->assertName($name);
        if (!isset($this->histograms[$name])) {
            $this->histogramBuckets[$name] = $buckets;
            $this->histograms[$name] = Histogram::empty($buckets);
        }
        $this->histograms[$name] = $this->histograms[$name]->record($value);
    }

    public function counter(string $name): int|float
    {
        $this->assertName($name);
        if ($this->cache !== null) {
            $value = $this->cache->get(self::COUNTER_PREFIX . $name, 0);
            return is_numeric($value) ? $value : 0;
        }

        return $this->counters[$name] ?? 0;
    }

    /** عکس‌لحظهٔ کامل سنجه‌ها. @return array{counters: array<string, int|float>, gauges: array<string, int|float>, timings: array<string, array{count:int, avg:float, max:float}>} */
    public function snapshot(): array
    {
        $counters = [];
        foreach ($this->counterNames as $name) {
            $counters[$name] = $this->counter($name);
        }
        $timings = [];
        foreach ($this->timings as $name => $values) {
            $timings[$name] = $this->timingStats($values);
        }

        return ['counters' => $counters, 'gauges' => $this->gauges, 'timings' => $timings];
    }

    /** @return array{name:string, buckets:list<float>, count:int, sum:float, p50:float, p90:float, p99:float}|null */
    public function histogramSnapshot(string $name): ?array
    {
        if (!isset($this->histograms[$name])) {
            return null;
        }
        $h = $this->histograms[$name];

        return [
            'name' => $name,
            'buckets' => $h->boundaries,
            'count' => $h->count,
            'sum' => round($h->sum, 3),
            'p50' => $h->quantile(0.5),
            'p90' => $h->quantile(0.9),
            'p99' => $h->quantile(0.99),
        ];
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.metrics',
            version: '0.1.0',
            name: 'Metrics',
            persianName: 'سنجه‌ها',
            layer: 2,
            phase: 460,
            group: 'observability',
            dependsOn: ['engine.cache'],
        );
    }

    /** @param list<float> $values @return array{count:int, avg:float, max:float} */
    private function timingStats(array $values): array
    {
        $count = count($values);
        if ($count === 0) {
            return ['count' => 0, 'avg' => 0.0, 'max' => 0.0];
        }

        return [
            'count' => $count,
            'avg' => round(array_sum($values) / $count, 3),
            'max' => round(max($values), 3),
        ];
    }

    private function assertName(string $name): void
    {
        if (!preg_match(self::NAME_PATTERN, $name)) {
            Exceptions\MetricsEngineException::raise(
                'نام سنجه نامعتبر — invalid metric name: ' . $name,
                ['name' => $name],
            );
        }
    }
}
