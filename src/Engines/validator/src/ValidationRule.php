<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator;

/**
 * قاعدهٔ اعتبارسنجی — شیء مقدار تغییرناپذیر (موتور ۱۱۷).
 *
 * بسته‌بندی نام قاعده + پارامتر اختیاری (مثل min، ۲). نمایش ساخت‌یافتهٔ قاعده
 * برای ارسال به مولد روان (ValidatorBuilder) و ثبت قواعد سفارشی.
 */
final readonly class ValidationRule
{
    public function __construct(
        public string $name,
        public ?string $param = null,
    ) {
    }

    /** تجزیهٔ رشتهٔ قاعده (مثل min:2) به ValidationRule. */
    public static function parse(string $rule): self
    {
        $parts = explode(':', $rule, 2);

        return new self($parts[0], $parts[1] ?? null);
    }
}
