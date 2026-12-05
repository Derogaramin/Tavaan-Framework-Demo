<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventStore;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۳ — Event Store: ذخیرهٔ پایدار و only-append رخدادها.
 *
 * ستون فقری پایدار برای بازپخش رویدادها (کنترل ریسک از دست رفتن پیام در Event Bus).
 * append → seq یکتا و افزایشی؛ all/since برای بازپخش.
 * phase 720، layer 2، group event، profile shared+full، survival non-vital.
 */
final class EventStoreEngine extends AbstractEngine
{
    private int $seq = 0;

    /** @var list<array{id:int, seq:int, type:string, payload:mixed, recordedAt:float}> */
    private array $events = [];

    public function append(string $type, mixed $payload): int
    {
        $id = ++$this->seq;
        $this->events[] = [
            'id' => $id,
            'seq' => $id,
            'type' => $type,
            'payload' => $payload,
            'recordedAt' => microtime(true),
        ];

        return $id;
    }

    /** @return list<array{id:int, seq:int, type:string, payload:mixed, recordedAt:float}> */
    public function all(): array
    {
        return $this->events;
    }

    /** @return list<array{...}> رخدادهای با seq بزرگ‌تر از $since */
    public function since(int $since): array
    {
        return array_values(array_filter(
            $this->events,
            static fn (array $e): bool => $e['seq'] > $since,
        ));
    }

    public function count(): int
    {
        return count($this->events);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.event-store',
            version: '0.1.0',
            name: 'Event Store',
            persianName: 'ذخیرهٔ رویداد',
            contract: 'EngineContract',
            layer: 2,
            phase: 720,
            group: 'event',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
