<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventEmitter;

/**
 * رویداد صادرشده — شیء مقدار تغییرناپذیر (موتور ۹۴).
 *
 * یک رخداد دیباگ ضبط‌شده: type، data، at (میلی‌ثانیه epoch). برای ردیابی دیباگ
 * (نه جایگزین EventBus/EventDispatcher — ضبط‌کنندهٔ رویداد توسعه است).
 */
final readonly class EmittedEvent
{
    public function __construct(
        public string $type,
        public mixed $data,
        public float $at,
    ) {}
}
