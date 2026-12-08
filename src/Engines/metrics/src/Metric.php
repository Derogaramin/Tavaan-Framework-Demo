<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics;

/**
 * سنجه — شیء مقدار تغییرناپذیر (موتور ۳۴).
 *
 * یک خوانش سنجه در عکس‌لحظه: name، type (counter/gauge/timing/histogram)،
 * value، tags (اختیاری). برای بازرسی ساختاریافتهٔ عکس‌لحظه به‌جای آرایه خام.
 */
final readonly class Metric
{
    public function __construct(
        public string $name,
        public string $type,
        public int|float $value,
        public ?Tags $tags = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'value' => $this->value,
            'tags' => $this->tags?->signature() ?? '',
        ];
    }
}
