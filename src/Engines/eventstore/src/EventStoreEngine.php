<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventStore;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\EventStore\Exceptions\EventStoreEngineException;

/**
 * موتور ۷۳ — Event Store: بافر only-append درون‌حافظه‌ای رخدادها (volatile).
 *
 * نکتهٔ صداقت بقا: این موتور درون‌حافظه‌ای است (آرایهٔ PHP) و پس از پایان
 * فرایند از بین می‌رود — «پایدار/persistent» نیست. ماندگاری واقعی (پایگاه‌داده)
 * در گام ۴ (engine.database) اضافه می‌شود؛ تا آن‌گاه این موتور صرفاً بافر
 * یکتا و افزایشی seq فراهم می‌کند تا Event Bus پیام‌ها را از دست ندهد و
 * بازپخش (replay) در طول عمر فرایند ممکن بماند.
 *
 * append → seq یکتا و افزایشی (id == seq)؛ all/since برای بازپخش؛
 * stream(aggregateId) برای تصویرسازی جریانِ یکAggregate؛
 * replay(since, applier) راحتِ بازسازی حالت بدون عارضهٔ جانبی.
 * phase 720، layer 2، group event، profile shared+full، survival non-vital.
 */
final class EventStoreEngine extends AbstractEngine
{
    private int $seq = 0;

    /**
     * @var list<array{id:int, seq:int, type:string, payload:mixed, aggregateId:?string, version:int, schemaVersion:int, recordedAt:float}>
     */
    private array $events = [];

    /**
     * افزودن رخداد به بافر only-append.
     *
     * @param ?string $aggregateId   شناسهٔ Aggregate (اختیاری، برای تصویرسازی جریان)
     * @param int $schemaVersion     نسخهٔ شمای payload (پیش‌فرض ۱)
     * @return int شناسهٔ یکتای رخداد (== seq)
     */
    public function append(string $type, mixed $payload, ?string $aggregateId = null, int $schemaVersion = 1): int
    {
        if ($type === '' ) {
            EventStoreEngineException::raise('نوع رخداد خالی است — event type empty', ['type' => $type]);
        }
        $id = ++$this->seq;
        $this->events[] = [
            'id' => $id,
            'seq' => $id,
            'type' => $type,
            'payload' => $payload,
            'aggregateId' => $aggregateId,
            'version' => $id,
            'schemaVersion' => max(1, $schemaVersion),
            'recordedAt' => microtime(true),
        ];

        return $id;
    }

    /**
     * @return list<array{id:int, seq:int, type:string, payload:mixed, aggregateId:?string, version:int, schemaVersion:int, recordedAt:float}>
     */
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

    /** @return list<array{...}> رخدادهای یک Aggregate (به‌ترتیب seq) */
    public function stream(string $aggregateId): array
    {
        return array_values(array_filter(
            $this->events,
            static fn (array $e): bool => $e['aggregateId'] === $aggregateId,
        ));
    }

    /**
     * بازپخش راحت: رخدادهای جدیدتر از $since را به‌ترتیب به $applier می‌سپارد.
     *
     * @param callable(array<string, mixed>): void $applier تابع اعمال‌کنندهٔ رخداد
     */
    public function replay(int $since, callable $applier): void
    {
        foreach ($this->since($since) as $event) {
            $applier($event);
        }
    }

    public function count(): int
    {
        return count($this->events);
    }

    protected function isHealthyCheck(): bool
    {
        return is_array($this->events);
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
