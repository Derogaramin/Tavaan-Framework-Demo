<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cookie;

/**
 * نمایهٔ امنیتی کوکی — تغییرناپذیر.
 *
 * پیش‌فرض امن: Secure; HttpOnly; SameSite=Strict; Path=/; Max-Age=3600.
 */
final readonly class CookieProfile
{
    public function __construct(
        public int $maxAge = 3600,
        public string $path = '/',
        public bool $secure = true,
        public bool $httpOnly = true,
        public string $sameSite = 'Strict',
        public ?string $domain = null,
    ) {
    }

    public static function default(): self
    {
        return new self();
    }
}
