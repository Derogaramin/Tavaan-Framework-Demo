<?php

declare(strict_types=1);

namespace Tavaan\Coordination;

use Tavaan\Contracts\CoordinatorContract;
use Tavaan\Contracts\Manifest;

/**
 * هماهنگ‌کنندهٔ ۵۰ — منابع: پایش سقف حافظه و منابع در زمان هماهنگی.
 *
 * تجاوز از سقف حافظه = CoordinatorException. بدون منطق تجاری.
 * phase 950، layer 3، group orchestration، profile shared+full، survival vital.
 */
final class ResourceCoordinator implements CoordinatorContract
{
    public function __construct(private readonly int $memoryLimitMb = 512)
    {
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'coordinator.resource',
            version: '0.1.0',
            name: 'Resource Coordinator',
            persianName: 'هماهنگ‌کنندهٔ منابع',
            contract: 'CoordinatorContract',
            layer: 3,
            phase: 950,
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
        $used = $this->usedMb();
        if ($used > $this->memoryLimitMb) {
            \Tavaan\Exception\CoordinatorException::raise(
                'تجاوز از سقف حافظه — memory limit exceeded: ' . $used . 'MB / ' . $this->memoryLimitMb . 'MB',
                ['used_mb' => $used, 'limit_mb' => $this->memoryLimitMb],
            );
        }
    }

    public function usedMb(): int
    {
        return (int) ceil(memory_get_usage(true) / 1048576);
    }

    public function limitMb(): int
    {
        return $this->memoryLimitMb;
    }
}
