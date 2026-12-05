<?php

declare(strict_types=1);

namespace Tavaan\Engines\Clock;

/**
 * تصویر لحظه‌ای ساعت — تغییرناپذیر (timestamp + iso).
 *
 * برای ثبت زمان در رخدادها و لاگ‌ها بدون وابستگی مستقیم به ClockEngine.
 */
final readonly class ClockSnapshot
{
    public function __construct(
        public int $timestamp,
        public string $iso,
    ) {
    }

    public static function from(ClockEngine $clock): self
    {
        $now = $clock->now();

        return new self($now->getTimestamp(), $now->format(\DateTimeInterface::ATOM));
    }
}
