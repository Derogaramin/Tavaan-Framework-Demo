<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۰ — Audit: رخدادهای امنیتی (phase 390، security).
 *
 * ثبت رخداد با سطح و زمینه؛ پرس‌وجو بر اساس نوع؛ وابستگی: engine.logger.
 */
final class AuditEngine extends AbstractEngine
{
    /** @var list<array{id:int, event:string, level:string, context:array<string, mixed>, at:string}> */
    private array $events = [];
    private int $sequence = 0;

    public function __construct(private readonly ?\Tavaan\Engines\Observability\LoggerEngine $logger = null)
    {
    }

    /** ثبت رخداد؛ هم‌زمان در Logger (در صورت وجود) بدون silent failure. */
    public function record(string $event, string $level = 'info', array $context = []): int
    {
        $id = ++$this->sequence;
        $this->events[] = ['id' => $id, 'event' => $event, 'level' => $level, 'context' => $context, 'at' => date('c')];
        $this->logger?->log($level, 'audit.' . $event, $context);

        return $id;
    }

    /** @return list<array{id:int, event:string, level:string, context:array<string, mixed>, at:string}> */
    public function byEvent(string $event): array
    {
        return array_values(array_filter($this->events, static fn (array $e): bool => $e['event'] === $event));
    }

    public function count(): int
    {
        return count($this->events);
    }

    /** @return list<array{id:int, event:string, level:string, context:array<string, mixed>, at:string}> */
    public function recent(int $limit = 10): array
    {
        return array_slice(array_reverse($this->events), 0, $limit);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.audit', version: '0.1.0', name: 'Audit', persianName: 'ممیزی', layer: 2, phase: 390, group: 'security', dependsOn: ['engine.logger']);
    }
}
