<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

/**
 * شیء مقدار مانیفست پیش‌بارگذاری — تغییرناپذیر.
 *
 * فهرست مدخل‌های اعتبارسنجی‌شده (همه از Config منجمد، بدون ورودی کاربر) را نگه
 * می‌دارد. classes() فقط نام کلاس‌ها را برمی‌گرداند.
 *
 * @param list<PreloadEntry> $entries
 */
final readonly class PreloadManifest
{
    public function __construct(public array $entries)
    {
    }

    /** @return list<string> */
    public function classes(): array
    {
        return array_map(static fn (PreloadEntry $e): string => $e->class, $this->entries);
    }

    public function count(): int
    {
        return count($this->entries);
    }
}
