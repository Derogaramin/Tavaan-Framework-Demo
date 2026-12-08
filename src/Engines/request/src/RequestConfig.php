<?php

declare(strict_types=1);

namespace Tavaan\Engines\Request;

/**
 * پیکربندی درخواست — شیء مقدار تغییرناپذیر (موتور ۳۸).
 *
 * trustedProxies: فهرست IP پراکسی‌های مورداعتماد (برای clientIp از X-Forwarded-For).
 * baseUrl: پایهٔ URL اختیاری (برای absolute). standalone (وابستگی []).
 *
 * @param list<string> $trustedProxies
 */
final readonly class RequestConfig
{
    /**
     * @param list<string> $trustedProxies
     */
    public function __construct(
        public array $trustedProxies = [],
        public ?string $baseUrl = null,
    ) {
    }
}
