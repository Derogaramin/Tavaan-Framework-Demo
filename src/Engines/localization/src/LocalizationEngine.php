<?php

declare(strict_types=1);

namespace Tavaan\Engines\Localization;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Exception\Configuration\ConfigInvalid;

/**
 * موتور ۹۵ — Localization: بومی‌سازی (phase 1100، localization).
 *
 * locale فعال + مجموعهٔ localeهای مجاز + جهت متن (RTL پیش‌فرض — PersianFirst).
 *
 * MEDIUM (گروه ۷b): LocaleConfig VO (پیش‌فرض fa/en/ar)؛ Session اختیاری برای
 * ماندگاری locale بین درخواست‌ها؛ negotiate هدر Accept-Language را تحلیل و
 * بهترین تطابق را برمی‌گرداند. پیش‌فرض‌ها Persian-first (fa/rtl).
 *
 * وابستگی: [] (یا engine.session اگر ماندگاری تزریق شود؛ در StackFactory اختیاری).
 */
final class LocalizationEngine extends AbstractEngine
{
    private const SESSION_KEY = 'tavaan.locale';

    private string $locale = 'fa';

    public function __construct(
        private readonly LocaleConfig $config = new LocaleConfig(),
        private readonly ?SessionEngine $session = null,
    ) {
        $this->locale = $this->config->default;
        // بازیابی locale از نشست در زمان ساخت (اگر تزریق شده باشد).
        if ($this->session !== null) {
            $stored = $this->session->get(self::SESSION_KEY);
            if (is_string($stored) && $stored !== '' && $this->config->isSupported($stored)) {
                $this->locale = $stored;
            }
        }
    }

    public function setLocale(string $locale): void
    {
        if (!$this->config->isSupported($locale)) {
            ConfigInvalid::raise('locale نامجاز — unsupported locale: ' . $locale, ['locale' => $locale]);
        }
        $this->locale = $locale;
        if ($this->session !== null) {
            $this->session->set(self::SESSION_KEY, $locale);
        }
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /** جهت متن؛ فارسی/عربی RTL. */
    public function direction(): string
    {
        return in_array($this->locale, $this->config->rtlLocales(), true) ? 'rtl' : 'ltr';
    }

    /** @return list<string> */
    public function available(): array
    {
        return $this->config->supported;
    }

    /**
     * مذاکرهٔ Accept-Language: تحلیل هدر + بازگشت بهترین تطابق از supported.
     * فرمت: `en-US,en;q=0.9,fa;q=0.8` → best match در supported (با یا بدون region).
     * عدم تطابق → default.
     */
    public function negotiate(string $acceptLanguage): string
    {
        $parsed = $this->parseAcceptLanguage($acceptLanguage);
        foreach ($parsed as $tag => $q) {
            $match = $this->matchSupported($tag);
            if ($match !== null) {
                return $match;
            }
        }

        return $this->config->default;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.localization',
            version: '0.1.0',
            name: 'Localization',
            persianName: 'بومی‌سازی',
            layer: 1,
            phase: 1100,
            group: 'localization',
            dependsOn: $this->session === null ? [] : ['engine.session'],
        );
    }

    // --- کمکی (private) ---

    /**
     * تحلیل Accept-Language → [tag => q] مرتب‌شده بر اساس q نزولی.
     * @return array<string, float>
     */
    private function parseAcceptLanguage(string $header): array
    {
        $parts = explode(',', $header);
        $tags = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $q = 1.0;
            if (preg_match('/^([a-zA-Z\-]+)\s*;\s*q=([0-9.]+)$/', $part, $m)) {
                $tag = strtolower($m[1]);
                $q = (float) $m[2];
            } else {
                $tag = strtolower($part);
            }
            $tags[$tag] = $q;
        }
        arsort($tags);

        return $tags;
    }

    /** تطابق یک tag (با/بدون region) با supported. */
    private function matchSupported(string $tag): ?string
    {
        $lang = strtolower(explode('-', $tag, 2)[0]);
        foreach ($this->config->supported as $supported) {
            if (strtolower($supported) === $lang) {
                return $supported;
            }
        }

        return null;
    }
}
