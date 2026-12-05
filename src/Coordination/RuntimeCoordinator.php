<?php

declare(strict_types=1);

namespace Tavaan\Coordination;

use Tavaan\Contracts\CoordinatorContract;
use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;

/**
 * هماهنگ‌کنندهٔ ۵۱ — Runtime: هماهنگی چرخهٔ boot و حالت‌های بقا/توسعه.
 *
 * در coordinate() تأیید می‌کند همهٔ موتورها boot شده‌اند (DoD #۴).
 * vitalEngines() فهرست موتورهای حیاتی برای حالت بقا را می‌دهد.
 * phase 960، layer 3، group orchestration، profile shared+full، survival vital.
 */
final class RuntimeCoordinator implements CoordinatorContract
{
    /** @param array<string, mixed> $engines */
    public function __construct(private readonly array $engines)
    {
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'coordinator.runtime',
            version: '0.1.0',
            name: 'Runtime Coordinator',
            persianName: 'هماهنگ‌کنندهٔ Runtime',
            contract: 'CoordinatorContract',
            layer: 3,
            phase: 960,
            group: 'orchestration',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }

    public function coordinate(): void
    {
        foreach ($this->engines as $id => $e) {
            if (!($e instanceof EngineContract)) {
                continue;
            }
            if ($e->state() !== LifecycleContract::STATE_BOOTED) {
                \Tavaan\Exception\CoordinatorException::raise(
                    'موتور بوت‌نشده — engine not booted: ' . $id,
                    ['engine' => $id, 'state' => $e->state()],
                );
            }
        }
    }

    /** @return list<string> شناسه‌های موتورهای حیاتی (حالت بقا) */
    public function vitalEngines(): array
    {
        $vital = [];
        foreach ($this->engines as $id => $e) {
            if ($e instanceof EngineContract && $e->manifest()->survival === 'vital') {
                $vital[] = $id;
            }
        }

        return $vital;
    }

    public function isDevMode(): bool
    {
        return getenv('TAVAAN_DEV') === '1';
    }
}
