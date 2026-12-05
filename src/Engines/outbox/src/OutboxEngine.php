<?php

declare(strict_types=1);

namespace Tavaan\Engines\Outbox;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۰ — Outbox: صندوق خروجی برای تحویل至少‌یک‌بار (at-least-once).
 *
 * پیام‌ها پیش از انتشار به Event Bus در Outbox ثبت می‌شوند؛ انتشار موفق → markSent.
 * پیام‌های ارسال‌نشده در pending() می‌مانند تا relay دوباره ارسال کند.
 * کنترل ریسک «از دست رفتن پیام در Event Bus» (گام ۸).
 * phase 680، layer 2، group queue، profile shared+full، survival non-vital.
 */
final class OutboxEngine extends AbstractEngine
{
    private int $seq = 0;

    /** @var list<array{id:int, event:mixed, sent:bool, createdAt:float}> */
    private array $messages = [];

    public function append(mixed $event): int
    {
        $id = ++$this->seq;
        $this->messages[] = [
            'id' => $id,
            'event' => $event,
            'sent' => false,
            'createdAt' => microtime(true),
        ];

        return $id;
    }

    /** @return list<array{id:int, event:mixed, sent:bool, createdAt:float}> */
    public function pending(): array
    {
        return array_values(array_filter(
            $this->messages,
            static fn (array $m): bool => !$m['sent'],
        ));
    }

    public function markSent(int $id): void
    {
        foreach ($this->messages as $i => $m) {
            if ($m['id'] === $id) {
                $this->messages[$i]['sent'] = true;

                return;
            }
        }
    }

    public function isSent(int $id): bool
    {
        foreach ($this->messages as $m) {
            if ($m['id'] === $id) {
                return $m['sent'];
            }
        }

        return false;
    }

    public function size(): int
    {
        return count($this->messages);
    }

    public function clear(): void
    {
        $this->messages = [];
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.outbox',
            version: '0.1.0',
            name: 'Outbox',
            persianName: 'صندوق خروجی',
            contract: 'EngineContract',
            layer: 2,
            phase: 680,
            group: 'queue',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
