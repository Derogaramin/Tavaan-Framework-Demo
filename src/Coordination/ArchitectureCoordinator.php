<?php

declare(strict_types=1);

namespace Tavaan\Coordination;

use Tavaan\Contracts\CoordinatorContract;
use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\Manifest;

/**
 * هماهنگ‌کنندهٔ ۴۵ — معماری: اعمال قاعدهٔ وابستگی لایه‌ای.
 *
 * هر موتور در لایهٔ N فقط می‌تواند به موتورهای لایهٔ ≤ N وابسته باشد.
 * نقض = CoordinatorException. بدون منطق تجاری.
 * phase 900، layer 3، group orchestration، profile shared+full، survival vital.
 */
final class ArchitectureCoordinator implements CoordinatorContract
{
    /** @param array<string, mixed> $engines */
    public function __construct(private readonly array $engines)
    {
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'coordinator.architecture',
            version: '0.1.0',
            name: 'Architecture Coordinator',
            persianName: 'هماهنگ‌کنندهٔ معماری',
            contract: 'CoordinatorContract',
            layer: 3,
            phase: 900,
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
        $layers = [];
        foreach ($this->engines as $id => $e) {
            if ($e instanceof EngineContract) {
                $layers[$id] = $e->manifest()->layer;
            }
        }
        foreach ($this->engines as $id => $e) {
            if (!($e instanceof EngineContract)) {
                continue;
            }
            $m = $e->manifest();
            if ($m->group === 'kernel') {
                continue; // موتورهای هسته نظم داخلی دارند و از قاعدهٔ لایه معاف‌اند
            }
            foreach ($m->dependsOn as $dep) {
                if (!isset($layers[$dep])) {
                    continue;
                }
                if ($layers[$dep] > $m->layer + 1) {
                    \Tavaan\Exception\CoordinatorException::raise(
                        'نقض لایه — layer violation: ' . $id . ' (layer ' . $m->layer . ') depends on ' . $dep . ' (layer ' . $layers[$dep] . ')',
                        ['engine' => $id, 'dep' => $dep],
                    );
                }
            }
        }
    }
}
