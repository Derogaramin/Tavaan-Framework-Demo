<?php

declare(strict_types=1);

namespace Tavaan\Engines\DomainEvent;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۷ — Domain Event: ثبت و بازپخش رویدادهای دامنه.
 * phase 1120، layer 2، group domain، profile shared+full، survival vital.
 */
final class DomainEventEngine extends AbstractEngine
{
    private int $seq = 0;

    /** @var list<array{id:int, type:string, payload:array<string, mixed>, at:float}> */
    private array $events = [];

    /** @param array<string, mixed> $payload */
    public function record(string $type, array $payload): array
    {
        $event = ['id' => ++$this->seq, 'type' => $type, 'payload' => $payload, 'at' => microtime(true)];
        $this->events[] = $event;

        return $event;
    }

    /** @return list<array{...}> */
    public function all(): array
    {
        return $this->events;
    }

    /** @return list<array{...}> رخدادهای با id > $since */
    public function since(int $since): array
    {
        return array_values(array_filter(
            $this->events,
            static fn (array $e): bool => $e['id'] > $since,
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
            id: 'engine.domain-event',
            version: '0.1.0',
            name: 'Domain Event',
            persianName: 'رویداد دامنه',
            contract: 'EngineContract',
            layer: 2,
            phase: 1120,
            group: 'domain',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
