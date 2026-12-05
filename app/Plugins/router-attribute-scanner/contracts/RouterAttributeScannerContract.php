<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

/**
 * قرارداد اختصاصی افزونهٔ پویشگر مسیر — کشف مسیرهای اعلانی.
 */
interface RouterAttributeScannerContract
{
    public function scanner(): RouteScanner;

    /**
     * پویش فهرستی از کلاس‌های کنترلر و بازگرداندن تعریف مسیرها.
     *
     * @param list<class-string> $classes
     * @return list<RouteDefinition>
     */
    public function scan(array $classes): array;
}
