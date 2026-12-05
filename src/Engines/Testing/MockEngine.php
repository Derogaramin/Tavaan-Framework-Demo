<?php

declare(strict_types=1);

namespace Tavaan\Engines\Testing;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۸۷ — Mock: ساخت ماک و stub برای تست قطعی.
 * phase 1020، layer 1، group testing، profile shared+full، survival non-vital.
 */
final class MockEngine extends AbstractEngine
{
    /** ساخت یک spy که فراخوانی‌ها را ثبت می‌کند. */
    public function spy(): object
    {
        return new class {
            /** @var list<array{method:string, args:list<mixed>}> */
            public array $calls = [];

            public function __call(string $method, array $args): void
            {
                $this->calls[] = ['method' => $method, 'args' => $args];
            }
        };
    }

    /** ساخت stub که همواره مقدار ثابت برمی‌گرداند. */
    public function stub(mixed $value): callable
    {
        return static fn (): mixed => $value;
    }

    public function callCount(object $spy): int
    {
        return count($spy->calls ?? []);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.mock',
            version: '0.1.0',
            name: 'Mock',
            persianName: 'ماک',
            contract: 'EngineContract',
            layer: 1,
            phase: 1020,
            group: 'testing',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
