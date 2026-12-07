<?php

declare(strict_types=1);

namespace Tavaan\Engines\SecurityMonitor;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Logger\LoggerEngine;

/**
 * موتور ۳۷ — Security Monitor: پایش امنیتی پنجره‌ای (phase 490، observability).
 *
 * شمارندهٔ رخدادهای ناهنجار با پنجرهٔ زمانی (decay) + سطح تهدید بر پایهٔ آستانه.
 * آستانه/پنجره از ConfigEngine خوانده می‌شوند (سراسری یا هر-رخداد). با CacheEngine
 * شمارنده‌های پنجره‌ای پایدار می‌شوند. هنگام گذار به red، LoggerEngine خطا ثبت
 * می‌کند و هوک‌های onRed فراخوانی می‌شوند. clear برای بازیابی.
 *
 * وابستگی: engine.config، engine.cache، engine.logger.
 */
final class SecurityMonitorEngine extends AbstractEngine
{
    private const CACHE_PREFIX = 'sm:';
    private const DEFAULT_THRESHOLD = 5;
    private const DEFAULT_WINDOW = 3600;

    /** @var array<string, array{count:int, window_start:int}> */
    private array $counters = [];

    private string $lastLevel = 'green';

    /** @var list<callable> */
    private array $redHooks = [];

    public function __construct(
        private readonly Config $config,
        private readonly ?CacheEngine $cache = null,
        private readonly ?LoggerEngine $logger = null,
        private readonly ?ClockEngine $clock = null,
    ) {}

    /** بازنویسی آستانهٔ سراسری (پشکال‌سازی قدیمی، برتر از Config). */
    public function useThreshold(int $threshold): void
    {
        $this->config->set('security.monitor.threshold', max(1, $threshold));
    }

    /** افزایش شمارندهٔ رخداد؛ گذار به red → لاگ + هوک‌ها. */
    public function increment(string $event): void
    {
        $bucket = $this->loadBucket($event);
        $now = $this->now();
        $window = $this->windowSeconds();
        if ($now - $bucket['window_start'] > $window) {
            $bucket = ['count' => 0, 'window_start' => $now];
        }
        $bucket['count']++;
        $bucket['window_start'] = $bucket['window_start'] === 0 ? $now : $bucket['window_start'];
        $this->saveBucket($event, $bucket);
        $this->maybeAlertRed($event);
    }

    public function counter(string $event): int
    {
        return $this->loadBucket($event)['count'];
    }

    /** @return array{threat_level:string, total:int, counters:array<string, int>} */
    public function status(): array
    {
        $counters = [];
        $total = 0;
        foreach ($this->allEvents() as $event) {
            $count = $this->counter($event);
            $counters[$event] = $count;
            $total += $count;
        }
        $threshold = $this->threshold();
        $level = $total === 0 ? 'green' : ($total < $threshold ? 'yellow' : 'red');

        return ['threat_level' => $level, 'total' => $total, 'counters' => $counters];
    }

    /** ثبت هوک گذار به red. */
    public function onRed(callable $hook): void
    {
        $this->redHooks[] = $hook;
    }

    /** بازیابی: پاک‌سازی یک رخداد یا همه. */
    public function clear(?string $event = null): void
    {
        if ($event !== null) {
            $this->saveBucket($event, ['count' => 0, 'window_start' => $this->now()]);
            return;
        }
        foreach ($this->allEvents() as $ev) {
            $this->saveBucket($ev, ['count' => 0, 'window_start' => $this->now()]);
        }
        $this->lastLevel = 'green';
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.security-monitor',
            version: '0.1.0',
            name: 'Security Monitor',
            persianName: 'پایش امنیت',
            layer: 2,
            phase: 490,
            group: 'observability',
            dependsOn: ['engine.config', 'engine.cache', 'engine.logger'],
        );
    }

    /** آستانه: سراسری یا هر-رخداد (security.monitor.threshold.<event>). */
    private function threshold(?string $event = null): int
    {
        $global = (int) $this->config->get('security.monitor.threshold', self::DEFAULT_THRESHOLD);
        if ($event !== null) {
            $per = $this->config->get('security.monitor.threshold.' . $event);
            if (is_int($per) && $per >= 1) {
                return $per;
            }
        }

        return max(1, $global);
    }

    private function windowSeconds(): int
    {
        return max(1, (int) $this->config->get('security.monitor.window_seconds', self::DEFAULT_WINDOW));
    }

    /** زمان جاری (ثانیه): ClockEngine تزریق‌شده در صورت وجود (قطعی در تست)، در غیر اینصورت wall-clock. */
    private function now(): int
    {
        return $this->clock !== null ? $this->clock->nowUtc()->getTimestamp() : time();
    }

    /** @return array{count:int, window_start:int} با decay خواندنی (پنجرهٔ منقضی → صفر). */
    private function loadBucket(string $event): array
    {
        if ($this->cache !== null) {
            $cached = $this->cache->get(self::CACHE_PREFIX . $event);
            if (is_array($cached) && isset($cached['count'], $cached['window_start'])) {
                return $this->decay($cached);
            }
        }

        return $this->decay($this->counters[$event] ?? ['count' => 0, 'window_start' => 0]);
    }

    /** اعمال decay خواندنی: پنجرهٔ منقضی → شمارنده صفر (بدون جهش). @param array{count:int, window_start:int} $bucket @return array{count:int, window_start:int} */
    private function decay(array $bucket): array
    {
        if ($bucket['window_start'] > 0 && ($this->now() - $bucket['window_start']) > $this->windowSeconds()) {
            return ['count' => 0, 'window_start' => $bucket['window_start']];
        }

        return $bucket;
    }

    /** @param array{count:int, window_start:int} $bucket */
    private function saveBucket(string $event, array $bucket): void
    {
        $this->counters[$event] = $bucket;
        if ($this->cache !== null) {
            $this->cache->set(self::CACHE_PREFIX . $event, $bucket, $this->windowSeconds());
        }
    }

    /** @return list<string> */
    private function allEvents(): array
    {
        $events = array_keys($this->counters);
        if ($this->cache !== null) {
            // رویدادهای شناخته‌شدهٔ پیش‌فرض + هر کلید شمارندهٔ درون‌حافظه‌ای.
            $events = array_unique(array_merge($events, ['failed_login', 'csrf_fail', 'rate_limited', 'captcha_fail']));
        }

        return array_values($events);
    }

    /** گذار به red → لاگ خطا + هوک‌ها (یک‌بار در هر گذار). */
    private function maybeAlertRed(string $event): void
    {
        $status = $this->status();
        if ($status['threat_level'] === 'red' && $this->lastLevel !== 'red') {
            $this->lastLevel = 'red';
            $context = ['event' => $event, 'status' => $status];
            $this->logger?->error('security.red', $context);
            foreach ($this->redHooks as $hook) {
                $hook($status);
            }
        } elseif ($status['threat_level'] !== 'red') {
            $this->lastLevel = $status['threat_level'];
        }
    }
}
