<?php

declare(strict_types=1);

namespace Tavaan\Engines\DomainEvent;

use Tavaan\Contracts\Manifest;
use Tavaan\Domain\DomainEventSinkInterface;
use Tavaan\Domain\PayloadRedactorInterface;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۷ — Domain Event: ثبت و بازپخش رویدادهای دامنه.
 *
 * بازنویسی کامل (DOC-FOLLOWUP-010 + DOC-FOLLOWUP-013، گروه ۵b):
 *  - **رفع نشت payload (CRITICAL)**: PayloadRedactorInterface پیش از ذخیره/بازارسال
 *    payload را رداکت می‌کند (SensitiveFieldRedactor پیش‌فرض: password/token/secret/
 *    hash/api_key/pin → '[redacted]'). رخداد UserPasswordChanged دیگر هش را نشت نمی‌کند.
 *  - **hook به EventStore (DOC-FOLLOWUP-010 resolved)**: DomainEventSinkInterface +
 *    EventStoreSink آداپتور؛ رخدادها پس از redaction به سینک سپرده می‌شوند.
 *  - **هم‌راستایی شمای EventStore**: رخداد کامل با کلیدهای {id, seq, type, payload,
 *    aggregateId, version, schemaVersion, recordedAt} (نه کلید legacy `at`).
 *  - standalone-safe: sink/redactor nullable → رخداد محلی با همان شما ساخته می‌شود.
 *
 * phase 1120، layer 2، group domain، profile shared+full، survival vital.
 * dependsOn: [] (sink تزریق‌شده/قابل‌تعویض — الگوی Hydrator/IdentityMap تنبل OrmCore).
 */
final class DomainEventEngine extends AbstractEngine
{
    private int $seq = 0;

    /**
     * @var list<array{id:int, seq:int, type:string, payload:array<string, mixed>, aggregateId:?string, version:int, schemaVersion:int, recordedAt:float}>
     */
    private array $events = [];

    public function __construct(
        private readonly ?DomainEventSinkInterface $sink = null,
        private readonly ?PayloadRedactorInterface $redactor = null,
    ) {
    }

    /**
     * ثبت یک رخداد دامنه — redact + سپردن به سینک (یا ساخت محلی).
     *
     * @param array<string, mixed> $payload
     * @return array{id:int, seq:int, type:string, payload:array<string, mixed>, aggregateId:?string, version:int, schemaVersion:int, recordedAt:float}
     */
    public function record(string $type, array $payload, ?string $aggregateId = null, int $schemaVersion = 1, ?int $version = null): array
    {
        $payload = $this->redactor?->redact($type, $payload) ?? $payload;
        if ($this->sink !== null) {
            $event = $this->sink->record($type, $payload, $aggregateId, $schemaVersion, $version);
            $this->events[] = $event;

            return $event;
        }

        $id = ++$this->seq;
        $event = [
            'id' => $id,
            'seq' => $id,
            'type' => $type,
            'payload' => $payload,
            'aggregateId' => $aggregateId,
            'version' => $version ?? $id,
            'schemaVersion' => max(1, $schemaVersion),
            'recordedAt' => microtime(true),
        ];
        $this->events[] = $event;

        return $event;
    }

    /**
     * @return list<array{id:int, seq:int, type:string, payload:array<string, mixed>, aggregateId:?string, version:int, schemaVersion:int, recordedAt:float}>
     */
    public function all(): array
    {
        // کپی سطحی برای تغییرناپذیری به فراخوان.
        return array_map(static fn (array $e): array => [...$e], $this->events);
    }

    /** @return list<array{...}> رخدادهای با seq > $since */
    public function since(int $since): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (array $e): bool => $e['seq'] > $since,
        ));
    }

    public function count(): int
    {
        return count($this->events);
    }

    protected function isHealthyCheck(): bool
    {
        return is_array($this->events) && ($this->sink === null || $this->sink instanceof DomainEventSinkInterface);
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
