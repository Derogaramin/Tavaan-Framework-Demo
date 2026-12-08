<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

/**
 * span — شیء مقدار تغییرناپذیر (موتور ۳۵).
 *
 * ردیابی بازه‌ای: traceId (یک به ازای هر trace)، spanId (یک به ازای هر span)،
 * parentId (والد یا null برای root)، name، attributes، events، startedAt/endedAt
 * (میلی‌ثانیه epoch)، durationMs، status ('ok'|'error'|null)، sampled.
 *
 * @param array<string, mixed> $attributes
 * @param list<SpanEvent> $events
 */
final readonly class Span
{
    public function __construct(
        public string $traceId,
        public string $spanId,
        public ?string $parentId,
        public string $name,
        public array $attributes,
        public array $events,
        public float $startedAt,
        public ?float $endedAt,
        public ?float $durationMs,
        public ?string $status,
        public bool $sampled,
    ) {}

    public function isFinished(): bool
    {
        return $this->endedAt !== null;
    }
}
