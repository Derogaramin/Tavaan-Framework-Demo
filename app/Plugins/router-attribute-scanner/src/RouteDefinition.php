<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

/**
 * تعریف مسیر استخراج‌شده از ویژگی #[Route] — تغییرناپذیر.
 *
 * خروجی پویشگر: متد، مسیر، و جفت (کلاس، متد) گرداننده که جدول مسیریابی
 * را برای RouterEngine می‌سازد.
 */
final readonly class RouteDefinition
{
    public function __construct(
        public string $method,
        public string $path,
        public string $handlerClass,
        public string $handlerMethod,
    ) {
    }
}
