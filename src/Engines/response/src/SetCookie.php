<?php

declare(strict_types=1);

namespace Tavaan\Engines\Response;

/**
 * کوکی Set-Cookie — شیء مقدار تغییرناپذیر (موتور ۳۹).
 *
 * بسته‌بندی نام/مقدار/پروفایل امنیتی کوکی برای Response. پیش‌فرض امن:
 * Secure; HttpOnly; SameSite=Lax; Path=/; Max-Age=3600.
 * standalone (بدون وابستگی به engine.cookie — هدر درجا ساخته می‌شود).
 */
final readonly class SetCookie
{
    public function __construct(
        public string $name,
        public string $value = '',
        public int $maxAge = 3600,
        public string $path = '/',
        public bool $secure = true,
        public bool $httpOnly = true,
        public string $sameSite = 'Lax',
        public ?string $domain = null,
    ) {
        if ($this->name === '') {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'نام کوکی خالی است — cookie name must not be empty',
                [],
            );
        }
        if (!in_array($this->sameSite, ['Strict', 'Lax', 'None'], true)) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'SameSite باید Strict|Lax|None باشد — invalid SameSite: ' . $this->sameSite,
                ['sameSite' => $this->sameSite],
            );
        }
    }

    /** هدر Set-Cookie استاندارد (نام=value; فلگ‌های امنیتی). */
    public function toHeader(): string
    {
        $parts = [$this->name . '=' . rawurlencode($this->value)];
        $parts[] = 'Max-Age=' . max(0, $this->maxAge);
        $parts[] = 'Path=' . $this->path;
        if ($this->domain !== null && $this->domain !== '') {
            $parts[] = 'Domain=' . $this->domain;
        }
        if ($this->secure) {
            $parts[] = 'Secure';
        }
        if ($this->httpOnly) {
            $parts[] = 'HttpOnly';
        }
        $parts[] = 'SameSite=' . $this->sameSite;

        return implode('; ', $parts);
    }
}
