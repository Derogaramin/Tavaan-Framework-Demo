<?php

declare(strict_types=1);

namespace Tavaan\Engines\Debug;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۲ — Debug: کمکی دیباگ بومی (فقط حالت توسعه).
 * phase 1070، layer 2، group debug، profile full، survival non-vital.
 */
final class DebugEngine extends AbstractEngine
{
    /** @var list<string> */
    private array $log = [];

    public function dump(mixed $value, string $label = ''): void
    {
        $this->log[] = ($label !== '' ? $label . ': ' : '') . var_export($value, true);
    }

    public function log(string $message): void
    {
        $this->log[] = $message;
    }

    /** @return list<string> */
    public function entries(): array
    {
        return $this->log;
    }

    public function clear(): void
    {
        $this->log = [];
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.debug',
            version: '0.1.0',
            name: 'Debug',
            persianName: 'دیباگ',
            contract: 'EngineContract',
            layer: 2,
            phase: 1070,
            group: 'debug',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
