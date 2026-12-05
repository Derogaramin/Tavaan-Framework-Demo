<?php

declare(strict_types=1);

namespace Tavaan\Engines\SecurityMonitor;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۷ — Security Monitor: پایش امنیتی (phase 490، observability).
 *
 * شمارندهٔ رخدادهای ناهنجار + سطح تهدید بر پایهٔ آستانه.
 * وابستگی: engine.config.
 */
final class SecurityMonitorEngine extends AbstractEngine
{
    /** @var array<string, int> */
    private array $counters = ['failed_login' => 0, 'csrf_fail' => 0, 'rate_limited' => 0, 'captcha_fail' => 0];
    private int $threshold = 5;

    public function useThreshold(int $threshold): void
    {
        $this->threshold = max(1, $threshold);
    }

    public function increment(string $event): void
    {
        if (!array_key_exists($event, $this->counters)) {
            $this->counters[$event] = 0;
        }
        $this->counters[$event]++;
    }

    public function counter(string $event): int
    {
        return $this->counters[$event] ?? 0;
    }

    /** @return array{threat_level:string, total:int, counters:array<string, int>} */
    public function status(): array
    {
        $total = array_sum($this->counters);
        $level = $total === 0 ? 'green' : ($total < $this->threshold ? 'yellow' : 'red');

        return ['threat_level' => $level, 'total' => $total, 'counters' => $this->counters];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.security-monitor', version: '0.1.0', name: 'Security Monitor', persianName: 'پایش امنیتی', layer: 2, phase: 490, group: 'observability', dependsOn: ['engine.config']);
    }
}
