<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

/**
 * رویداد span — شیء مقدار تغییرناپذیر (موتور ۳۵).
 *
 * یک رویداد زمان‌دار درون یک span (مانند exceptions، annotations). نام + مهر
 * زمان + خصیصه‌های دلخواه.
 *
 * @param array<string, mixed> $attributes
 */
final readonly class SpanEvent
{
    public function __construct(
        public string $name,
        public float $at,
        public array $attributes = [],
    ) {}
}
