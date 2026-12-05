<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۵ — Localization: بومی‌سازی (phase 1100، localization).
 *
 * locale فعال + مجموعهٔ localeهای مجاز + جهت متن (RTL پیش‌فرض — PersianFirst).
 */
final class LocalizationEngine extends AbstractEngine
{
    private const AVAILABLE = ['fa', 'en', 'ar'];
    private string $locale = 'fa';

    public function setLocale(string $locale): void
    {
        if (!in_array($locale, self::AVAILABLE, true)) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise('locale نامجاز — unsupported locale: ' . $locale, ['locale' => $locale]);
        }
        $this->locale = $locale;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /** جهت متن؛ فارسی/عربی RTL. */
    public function direction(): string
    {
        return in_array($this->locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr';
    }

    /** @return list<string> */
    public function available(): array
    {
        return self::AVAILABLE;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.localization', version: '0.1.0', name: 'Localization', persianName: 'بومی‌سازی', layer: 1, phase: 1100, group: 'localization', dependsOn: []);
    }
}
