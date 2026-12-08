<?php

declare(strict_types=1);

namespace Tavaan\Engines\Response;

/**
 * پیکربندی پاسخ — شیء مقدار تغییرناپذیر (موتور ۳۹).
 *
 * allowlist میزبان‌های مجاز برای بازهدایت مطلق (open-redirect guard) و
 * هدرهای امنیتی پیش‌فرض. standalone (وابستگی []).
 *
 * @param list<string> $redirectAllowlist       میزبان‌های مجاز برای بازهدایت خارجی
 * @param array<string, string> $defaultSecurityHeaders هدرهای امنیتی پیش‌فرض
 */
final readonly class ResponseConfig
{
    /**
     * @param list<string> $redirectAllowlist
     * @param array<string, string> $defaultSecurityHeaders
     */
    public function __construct(
        public array $redirectAllowlist = [],
        public array $defaultSecurityHeaders = [],
    ) {
    }
}
