<?php

declare(strict_types=1);

namespace Tavaan\Engines\Router;

/**
 * مسیر کامپایل‌شده — شیء مقدار تغییرناپذیر (موتور ۴۱).
 *
 * بسته‌بندی متادیتای یک مسیر ثبت‌شده: روش/الگو/ریجکس کامپایل‌شده/پارامترها/نام/
 * میان‌افزارها. ریجکس با preg_quote روی اجزای تحتلفی کامپایل شده (ReDoS-safe با
 * کلاس منفی‌شدهٔ پیش‌فرض ([^/]+)).
 *
 * @param list<string> $params       نام پارامترهای مسیر
 * @param list<string> $middleware   شناسه‌های میان‌افزارهای این مسیر
 */
final readonly class Route
{
    /**
     * @param list<string> $params
     * @param list<string> $middleware
     */
    public function __construct(
        public string $method,
        public string $pattern,
        public string $compiledRegex,
        public array $params,
        public string $name,
        public array $middleware,
    ) {
    }
}
