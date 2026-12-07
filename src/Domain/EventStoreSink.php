<?php

declare(strict_types=1);

namespace Tavaan\Domain;

use Tavaan\Engines\EventStore\EventStoreEngine;

/**
 * آداپتور سینک رخداد دامنه روی EventStoreEngine درون‌حافظه‌ای (DOC-FOLLOWUP-010).
 *
 * EventStoreEngine::append() رخداد را با شمای کامل EventStore ذخیره می‌کند و
 * شناسهٔ رخداد را برمی‌گرداند. این آداپتور append را فرامی‌خواند، سپس رخدادِ کامل
 * را از EventStore::all() (آخرین عنصر) بازساخت می‌کند تا قرارداد DomainEventSinkInterface
 * (رخداد کامل برمی‌گردد) برآورده شود.
 *
 * LOW follow-up: وقتی گروه ۳ EventStore را روی engine.database بازسیم‌کشی کند،
 * خود EventStoreEngine می‌تواند مستقیماً DomainEventSinkInterface را پیاده کند
 * و این آداپتور حذف شود.
 */
final class EventStoreSink implements DomainEventSinkInterface
{
    public function __construct(
        private readonly EventStoreEngine $eventStore,
    ) {
    }

    public function record(string $type, array $payload, ?string $aggregateId = null, int $schemaVersion = 1, ?int $version = null): array
    {
        // append() در حالت فعلی version را == seq می‌کند؛ وقتی sink خود مستقیم
        // قرارداد را پیاده کند، version صریح پذیرفته خواهد شد. تا آن‌گاه version
        // داده‌شده صرفاً مستندسازی است (append آن را نادیده می‌گیرد).
        unset($version);
        $id = $this->eventStore->append($type, $payload, $aggregateId, $schemaVersion);
        $all = $this->eventStore->all();

        return $all[count($all) - 1];
    }
}
