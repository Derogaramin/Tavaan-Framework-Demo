<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Engines\Tracer\Exceptions\TracerEngineException;
use Tavaan\Engines\Ulid\UlidEngine;

/**
 * موتور ۳۵ — Tracer: ردیابی بازه‌ای توزیع‌شده (phase 470، observability).
 *
 * گروه ۹ رفع HIGH phantom dep + استثنا:
 *  - LoggerEngine اکنون واقعی است (هدایت start/end/attributes به لاگ).
 *  - استثنا از Infrastructure\Process به TracerEngineException اصلاح شد.
 *
 * بسط: Span VO (درخت والد-فرزند + durationMs + attributes + events)،
 * TraceContext W3C (`00-<trace>-<span>-01`) برای تزریق/استخراج، Sampler
 * (AlwaysOn/Off/Probabilistic)، SpanEvent، ULID برای traceId/spanId (یکتا در
 * فرایندهای گوناگون). پایان‌دادن span بازی = استثنا (بدون silent failure).
 *
 * وابستگی: engine.logger، engine.clock.
 */
final class TracerEngine extends AbstractEngine
{
    /** @var array<string, array{traceId:string, spanId:string, parent:?string, name:string, attributes:array<string, mixed>, events:list<SpanEvent>, started:float, ended:?float, sampled:bool}> */
    private array $spans = [];

    public function __construct(
        private readonly ?LoggerEngine $logger = null,
        private readonly ?ClockEngine $clock = null,
        private readonly ?UlidEngine $ulid = null,
        private readonly ?Sampler $sampler = null,
    ) {}

    public function startSpan(string $name, ?string $parentId = null): string
    {
        if ($parentId !== null && !isset($this->spans[$parentId])) {
            TracerEngineException::raise('span والد نیست — parent span missing: ' . $parentId, ['parent' => $parentId]);
        }
        $sampled = $this->sampler()?->shouldSample() ?? true;
        $traceId = $parentId !== null ? $this->spans[$parentId]['traceId'] : $this->newId();
        $spanId = $this->newId();
        $this->spans[$spanId] = [
            'traceId' => $traceId,
            'spanId' => $spanId,
            'parent' => $parentId,
            'name' => $name,
            'attributes' => [],
            'events' => [],
            'started' => microtime(true),
            'ended' => null,
            'sampled' => $sampled,
        ];
        $this->logger?->log('debug', 'trace.span.start', ['span' => $spanId, 'name' => $name, 'trace' => $traceId]);

        return $spanId;
    }

    public function setAttribute(string $spanId, string $key, mixed $value): void
    {
        if (!isset($this->spans[$spanId])) {
            TracerEngineException::raise('span یافت نشد — span not found: ' . $spanId, ['span' => $spanId]);
        }
        $this->spans[$spanId]['attributes'][$key] = $value;
    }

    /** @param array<string, mixed> $attributes */
    public function addEvent(string $spanId, string $name, array $attributes = []): void
    {
        if (!isset($this->spans[$spanId])) {
            TracerEngineException::raise('span یافت نشد — span not found: ' . $spanId, ['span' => $spanId]);
        }
        $this->spans[$spanId]['events'][] = new SpanEvent($name, microtime(true), $attributes);
    }

    public function endSpan(string $spanId): float
    {
        if (!isset($this->spans[$spanId])) {
            TracerEngineException::raise('span یافت نشد — span not found: ' . $spanId, ['span' => $spanId]);
        }
        if ($this->spans[$spanId]['ended'] !== null) {
            TracerEngineException::raise('span بازی پایان یافته — span already ended: ' . $spanId, ['span' => $spanId]);
        }
        $ended = microtime(true);
        $this->spans[$spanId]['ended'] = $ended;
        $duration = round(($ended - $this->spans[$spanId]['started']) * 1000, 3);
        $this->logger?->log('debug', 'trace.span.end', ['span' => $spanId, 'durationMs' => $duration]);

        return $duration;
    }

    /** بافت W3C برای یک span: `00-<trace>-<span>-01`. */
    public function traceContext(string $spanId): TraceContext
    {
        if (!isset($this->spans[$spanId])) {
            TracerEngineException::raise('span یافت نشد — span not found: ' . $spanId, ['span' => $spanId]);
        }
        $s = $this->spans[$spanId];

        return new TraceContext($this->toHex32($s['traceId']), $this->toHex16($s['spanId']));
    }

    /** تزریق بافت به سرگرد W3C (معادل traceContext.header). */
    public function injectContext(string $spanId): string
    {
        return $this->traceContext($spanId)->header();
    }

    /** استخراج بافت از سرگرد W3C. */
    public function extractContext(string $header): TraceContext
    {
        return TraceContext::parse($header);
    }

    /** @return list<array{id:string, name:string, parent:?string, durationMs:float, traceId:string}> تنها spanهای پایان‌یافتهٔ نمونه‌گیری‌شده */
    public function finishedSpans(): array
    {
        $out = [];
        foreach ($this->spans as $s) {
            if ($s['ended'] !== null && $s['sampled']) {
                $out[] = [
                    'id' => $s['spanId'],
                    'name' => $s['name'],
                    'parent' => $s['parent'],
                    'durationMs' => round(($s['ended'] - $s['started']) * 1000, 3),
                    'traceId' => $s['traceId'],
                ];
            }
        }

        return $out;
    }

    /** @return list<Span> عکس‌لحظهٔ تمام spanها به‌فرم تغییرناپذیر. */
    public function spans(): array
    {
        $out = [];
        foreach ($this->spans as $s) {
            $ended = $s['ended'];
            $out[] = new Span(
                traceId: $s['traceId'],
                spanId: $s['spanId'],
                parentId: $s['parent'],
                name: $s['name'],
                attributes: $s['attributes'],
                events: $s['events'],
                startedAt: $s['started'],
                endedAt: $ended,
                durationMs: $ended !== null ? round(($ended - $s['started']) * 1000, 3) : null,
                status: null,
                sampled: $s['sampled'],
            );
        }

        return $out;
    }

    public function count(): int
    {
        return count($this->spans);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.tracer',
            version: '0.1.0',
            name: 'Tracer',
            persianName: 'ردیاب',
            layer: 2,
            phase: 470,
            group: 'observability',
            dependsOn: ['engine.logger', 'engine.clock'],
        );
    }

    private function sampler(): ?Sampler
    {
        return $this->sampler;
    }

    /** شناسهٔ یکتا: ULID (اگر تزریق‌شود) یا hex تصادفی ۳۲-بیت. */
    private function newId(): string
    {
        return $this->ulid !== null ? $this->ulid->generate() : bin2hex(random_bytes(16));
    }

    /** نرمال‌سازی به hex ۳۲ (traceId). ULID ۲۶-کاراکتری → hex32 با هش sha256. */
    private function toHex32(string $id): string
    {
        if (preg_match('/^[0-9a-f]{32}$/', $id)) {
            return $id;
        }
        $hex = hash('sha256', $id);

        return substr($hex, 0, 32);
    }

    /** نرمال‌سازی به hex ۱۶ (spanId). */
    private function toHex16(string $id): string
    {
        if (preg_match('/^[0-9a-f]{16}$/', $id)) {
            return $id;
        }
        $hex = hash('sha256', $id);

        return substr($hex, 0, 16);
    }
}
