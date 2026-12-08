<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

/**
 * شیء مقدار مشخصهٔ ماک — تغییرناپذیر.
 *
 * نام کلاس/رابط هدف، نگاشت method→return، و پرچم ثبت فراخوانی‌ها را نگه
 * می‌دارد تا موتور ماک بتواند یک double رفتاری بدون eval بسازد.
 *
 * @param array<string, mixed> $methods
 */
final readonly class MockSpec
{
    public function __construct(
        public string $class,
        public array $methods,
        public bool $recordCalls = true,
    ) {
    }
}
