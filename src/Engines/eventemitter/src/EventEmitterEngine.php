<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventEmitter;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۴ — Event Emitter: صدور رویداد توسعه برای ردیابی (فقط حالت توسعه).
 * phase 1090، layer 2، group debug، profile full، survival non-vital.
 */
final class EventEmitterEngine extends AbstractEngine
{
    /** @var list<array{event:string, data:mixed, at:float}> */
    private array $emitted = [];

    public function emit(string $event, mixed $data = null): void
    {
        $this->emitted[] = ['event' => $event, 'data' => $data, 'at' => microtime(true)];
    }

    /** @return list<array{event:string, data:mixed, at:float}> */
    public function emitted(): array
    {
        return $this->emitted;
    }

    public function count(): int
    {
        return count($this->emitted);
    }

    public function clear(): void
    {
        $this->emitted = [];
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.event-emitter',
            version: '0.1.0',
            name: 'Event Emitter',
            persianName: 'صدورکنندهٔ رویداد',
            contract: 'EngineContract',
            layer: 2,
            phase: 1090,
            group: 'debug',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
