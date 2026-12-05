<?php

declare(strict_types=1);

namespace Tavaan\Coordination;

use Tavaan\Contracts\CoordinatorContract;
use Tavaan\Contracts\Manifest;

/**
 * هماهنگ‌کنندهٔ ۴۸ — سرویس: ثبت و اعتبارسنجی سرویس‌های مشترک بین ماژول‌ها.
 *
 * هر سرویس باید نام و قرارداد غیرخالی داشته باشد. بدون منطق تجاری.
 * phase 930، layer 3، group orchestration، profile shared+full، survival vital.
 */
final class ServiceCoordinator implements CoordinatorContract
{
    /** @var array<string, string> name => contract */
    private array $services = [];

    public function register(string $name, string $contract): void
    {
        $this->services[$name] = $contract;
    }

    public function has(string $name): bool
    {
        return isset($this->services[$name]);
    }

    public function count(): int
    {
        return count($this->services);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'coordinator.service',
            version: '0.1.0',
            name: 'Service Coordinator',
            persianName: 'هماهنگ‌کنندهٔ سرویس',
            contract: 'CoordinatorContract',
            layer: 3,
            phase: 930,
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
        foreach ($this->services as $name => $contract) {
            if ($name === '' || $contract === '') {
                \Tavaan\Exception\CoordinatorException::raise(
                    'سرویس بدون نام یا قرارداد — service without name/contract',
                    ['service' => $name],
                );
            }
        }
    }
}
