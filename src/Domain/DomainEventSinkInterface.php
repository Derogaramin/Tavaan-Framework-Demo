<?php

declare(strict_types=1);

namespace Tavaan\Domain;

/**
 * سینک رخداد دامنه — مقصدِ only-append برای رخدادهای ثبت‌شده (DOC-FOLLOWUP-010).
 *
 * DomainEventEngine رخدادها را پس از redaction به سینک می‌سپارد تا ماندگاری واقعی
 * (EventStore پایدار در گروه ۳) جدا از منطق ثبت/نسخه‌بندی دامنه باشد. سینک
 * رویدادِ کامل با شمای EventStore را برمی‌گرداند:
 *   {id, seq, type, payload, aggregateId, version, schemaVersion, recordedAt}.
 *
 * پیاده‌سازی مرجع: EventStoreSink (آداپتور روی EventStoreEngine درون‌حافظه‌ای).
 * وقتی گروه ۳ EventStore را روی engine.database بازسیم‌کشی کند، خود EventStoreEngine
 * می‌تواند مستقیماً این قرارداد را پیاده کند و آداپتور حذف شود (LOW follow-up).
 */
interface DomainEventSinkInterface
{
    /**
     * ثبت یک رخداد در سینک.
     *
     * @param array<string, mixed> $payload
     * @return array{id:int, seq:int, type:string, payload:array<string, mixed>, aggregateId:?string, version:int, schemaVersion:int, recordedAt:float}
     */
    public function record(string $type, array $payload, ?string $aggregateId = null, int $schemaVersion = 1, ?int $version = null): array;
}
