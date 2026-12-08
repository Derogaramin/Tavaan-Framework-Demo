<?php

declare(strict_types=1);

namespace Tavaan\Engines\Localization;

/**
 * شیء مقدار پیکربندی بومی‌سازی — تغییرناپذیر.
 *
 * نگه‌دارندهٔ localeهای مجاز (پیش‌فرض fa/en/ar)، locale پیش‌فرض و fallback.
 * پیش‌فرض‌ها Persian-first هستند (fa پیش‌فرض + rtl).
 *
 * موتور ۹۵ — Localization (phase 1100، localization).
 */
final readonly class LocaleConfig
{
    /**
     * @param list<string> $supported localeهای مجاز (ترتیب اولویت مذاکره)
     * @param string $default locale پیش‌فرض (boot)
     * @param string $fallback locale پشتیبان هنگام غیبت ترجمه
     */
    public function __construct(
        public array $supported = ['fa', 'en', 'ar'],
        public string $default = 'fa',
        public string $fallback = 'fa',
    ) {
    }

    /** آیا locale مجاز است؟ */
    public function isSupported(string $locale): bool
    {
        return in_array($locale, $this->supported, true);
    }

    /** localeهای RTL (فارسی/عربی). */
    public function rtlLocales(): array
    {
        return array_values(array_intersect($this->supported, ['fa', 'ar']));
    }
}
