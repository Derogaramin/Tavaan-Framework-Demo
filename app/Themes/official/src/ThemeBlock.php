<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official;

/**
 * بلوک تم — قطعهٔ محتوای HTML مرتبط با یک ناحیه، تغییرناپذیر.
 *
 * بلوک‌های غیرفعال در رندر نادیده گرفته می‌شوند.
 */
final readonly class ThemeBlock
{
    public function __construct(
        public string $key,
        public string $region,
        public string $html,
        public bool $isActive = true,
    ) {
    }

    public function isPlacedIn(string $region): bool
    {
        return $this->region === $region && $this->isActive;
    }
}
