<?php

declare(strict_types=1);

namespace Tavaan\Engines\Session;

/**
 * پیکربندی جلسه — شیء مقدار تغییرناپذیر (cross-group B، موتور ۳۱).
 *
 * پارامترهای امنیتی کوکی نشست: نام، طول‌عمر، HttpOnly، Secure، SameSite و
 * strict-mode. پیش‌فرض‌های امن OWASP: HttpOnly=true، SameSite=Lax،
 * useStrictMode=true. Secure به‌صورت خودکار از درخواست HTTPS تشخیص داده
 * می‌شود اگر `secure=false` (auto) باشد.
 */
final readonly class SessionConfig
{
    public const DEFAULT_COOKIE_NAME = 'tavaan_session';
    public const DEFAULT_LIFETIME = 3600;

    /**
     * @param string $cookieName       نام کوکی نشست
     * @param int $lifetimeSeconds     طول‌عمر نشست بر ثانیه (TTL در Cache)
     * @param bool $httpOnly           کوکی فقط HTTP (بدون دسترسی JS → ضد XSS)
     * @param bool $secure             کوکی فقط HTTPS؛ false = خودکار از درخواست
     * @param string $sameSite         SameSite: Lax|Strict|None (ضد CSRF)
     * @param bool $useStrictMode      رد شناسه‌های نشستِ ارائه‌شدهٔ ناشناخته
     */
    public function __construct(
        public string $cookieName = self::DEFAULT_COOKIE_NAME,
        public int $lifetimeSeconds = self::DEFAULT_LIFETIME,
        public bool $httpOnly = true,
        public bool $secure = false,
        public string $sameSite = 'Lax',
        public bool $useStrictMode = true,
    ) {
        if ($this->cookieName === '') {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'نام کوکی نشست خالی است — cookieName must not be empty',
                [],
            );
        }
        if (!in_array($this->sameSite, ['Lax', 'Strict', 'None'], true)) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'SameSite باید Lax|Strict|None باشد — invalid SameSite: ' . $this->sameSite,
                ['sameSite' => $this->sameSite],
            );
        }
        if ($this->lifetimeSeconds < 1) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'طول‌عمر نشست باید ≥۱ ثانیه باشد — lifetimeSeconds must be ≥1',
                ['lifetimeSeconds' => $this->lifetimeSeconds],
            );
        }
    }

    /** Secure مؤثر: پیکربندی یا تشخیص خودکار از درخواست HTTPS. */
    public function detectSecure(): bool
    {
        if ($this->secure) {
            return true;
        }
        $https = $_SERVER['HTTPS'] ?? '';
        $scheme = $_SERVER['REQUEST_SCHEME'] ?? '';
        $port = $_SERVER['SERVER_PORT'] ?? '';

        return ($https !== '' && strtolower((string) $https) !== 'off')
            || $scheme === 'https'
            || $port === '443';
    }

    /** هدر Set-Cookie فعال برای شناسهٔ نشست جاری. */
    public function activeCookieHeader(string $sessionId): string
    {
        $parts = [$this->cookieName . '=' . $sessionId, 'Path=/'];
        if ($this->httpOnly) {
            $parts[] = 'HttpOnly';
        }
        if ($this->detectSecure()) {
            $parts[] = 'Secure';
        }
        $parts[] = 'SameSite=' . $this->sameSite;

        return 'Set-Cookie: ' . implode('; ', $parts);
    }

    /** هدر Set-Cookie منقضی (پاک‌سازی کوکی کلاینت پس از destroy). */
    public function expiredCookieHeader(): string
    {
        return 'Set-Cookie: ' . $this->cookieName . '=; Path=/; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Max-Age=0';
    }

    /** اعمال ini کوکی نشست (best-effort — headers ممکن‌است ارسال‌شده باشند). */
    public function applyCookieIni(): void
    {
        $secure = $this->detectSecure();
        @ini_set('session.cookie_httponly', $this->httpOnly ? '1' : '0');
        @ini_set('session.cookie_samesite', $this->sameSite);
        @ini_set('session.cookie_secure', $secure ? '1' : '0');
        @ini_set('session.use_strict_mode', $this->useStrictMode ? '1' : '0');
        @ini_set('session.cookie_lifetime', (string) $this->lifetimeSeconds);
    }
}
