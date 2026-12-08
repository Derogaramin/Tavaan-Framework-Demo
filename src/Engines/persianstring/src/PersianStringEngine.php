<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianString;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۹ — Persian String: آشکارسازی فارسی، جهت RTL/LTR و نرمال‌سازی.
 *
 * CRITICAL (گروه ۸): `normalize()` دیگر U+200C ZWNJ (نیم‌فاصله) را حذف نمی‌کند —
 * حذف آن «می‌رم» را به «میرم» تبدیل می‌کرد و معنا را وارونه می‌ساخت. اکنون فقط
 * ZWSP (U+200B) و SHY (U+00AD) را برمی‌دارد و ZWNJ را دست‌نخورده باقی می‌گذارد.
 *
 * HIGH: `normalizeLetters()` نگاشت ثابت Arabic→Persian (ي→ی، ك→ک، ة→ه، ؤ→و،
 * إ/أ→ا، ى→ی، ګ→ک) را اعمال می‌کند. `normalizeAll()` ترکیب letters + ZWNJ
 * + یکپارچه‌سازی فضای سفید است.
 *
 * phase 820، layer 0، group persian-first، profile shared+full، survival vital.
 */
final class PersianStringEngine extends AbstractEngine
{
    private const PERSIAN_PATTERN = '/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u';

    /** ZWSP (U+200B) + SHY (U+00AD) — هرگز ZWNJ (U+200C) در این فهرست نیست. */
    private const INVISIBLE_STRIP = ["\xc2\xad", "\xe2\x80\x8b"];

    /** @var array<string, string> نگاشت Arabic→Persian (فارسی‌سازی حروف) */
    private const ARABIC_TO_PERSIAN = [
        'ي' => 'ی',   // Arabic Yeh → Persian Yeh
        'ك' => 'ک',   // Arabic Kaf → Persian Keheh
        'ة' => 'ه',   // Taa Marbuta → Heh
        'ؤ' => 'و',   // Waw with Hamza Above → Waw (Persian هم‌وار)
        'إ' => 'ا',   // Alef with Hamza Below → Alef
        'أ' => 'ا',   // Alef with Hamza Above → Alef
        'ى' => 'ی',   // Alef Maksura → Persian Yeh
        'ګ' => 'ک',   // Keheh with Ring → Persian Keheh
    ];

    public function isPersian(string $text): bool
    {
        return (bool) preg_match(self::PERSIAN_PATTERN, $text);
    }

    /**
     * نرمال‌سازی: حذف ZWSP + SHY، یکپارچه‌سازی فضای سفید و trim.
     * ZWNJ (U+200C) حفظ می‌شود — «می‌رم» ثابت می‌ماند.
     */
    public function normalize(string $text): string
    {
        $text = str_replace(self::INVISIBLE_STRIP, '', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * فارسی‌سازی حروف: Arabic → Persian با نگاشت ثابت.
     * `normalizeLetters('كيك') === 'کیک'`.
     */
    public function normalizeLetters(string $text): string
    {
        return strtr($text, self::ARABIC_TO_PERSIAN);
    }

    /**
     * ترکیب کامل: فارسی‌سازی حروف + حفظ ZWNJ + یکپارچه‌سازی فضای سفید + trim.
     */
    public function normalizeAll(string $text): string
    {
        return $this->normalize($this->normalizeLetters($text));
    }

    /**
     * درج استاندارد ZWNJ در پیشوندهای فعلی/چسبیدهٔ فارسی (می‌، ها‌، بی‌، نیم‌).
     * هنگام $insertStandard=true، «میرود» → «می‌رود» اگر پیشوند شناسایی شود.
     */
    public function normalizeZwnj(string $text, bool $insertStandard = true): string
    {
        if (!$insertStandard) {
            return $text;
        }
        $affixes = ['می', 'ها', 'بی', 'نیم', 'نشین'];
        foreach ($affixes as $affix) {
            // پیشوند به‌دنبال حرف فارسی (بدون نیم‌فاصلهٔ موجود) → ZWNJ درج کن.
            $pattern = '/(' . $affix . ')(?=[\x{0621}-\x{064A}\x{066E}-\x{06D5}])/u';
            $text = (string) preg_replace($pattern, '$1' . "\xe2\x80\x8c", $text);
        }

        return $text;
    }

    /** جهت اولین نویسهٔ قوی: 'rtl' یا 'ltr'. */
    public function direction(string $text): string
    {
        if (preg_match('/^[\s]*[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $text)) {
            return 'rtl';
        }

        return 'ltr';
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-string',
            version: '0.1.0',
            name: 'Persian String',
            persianName: 'رشتهٔ فارسی',
            contract: 'EngineContract',
            layer: 0,
            phase: 820,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
