<?php

declare(strict_types=1);

namespace Tavaan\Engines\Csrf;

/**
 * پیکربندی CSRF — شیء مقدار تغییرناپذیر (موتور ۲۶).
 *
 * singleUse: توکن پس از تأیید موفق چرخش می‌کند (یکبار‌مصرف — ضد بازپخش).
 * ttlSeconds: طول‌عمر توکن بر ثانیه؛ توکن منقضی‌شده رد می‌شود.
 */
final readonly class CsrfConfig
{
    public const DEFAULT_TTL = 3600;

    /**
     * @param bool $singleUse  چرخش توکن پس از تأیید موفق (یکبار‌مصرف)
     * @param int $ttlSeconds  طول‌عمر توکن بر ثانیه
     */
    public function __construct(
        public bool $singleUse = false,
        public int $ttlSeconds = self::DEFAULT_TTL,
    ) {
        if ($this->ttlSeconds < 1) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'طول‌عمر توکن CSRF باید ≥۱ ثانیه باشد — ttlSeconds must be ≥1',
                ['ttlSeconds' => $this->ttlSeconds],
            );
        }
    }
}
