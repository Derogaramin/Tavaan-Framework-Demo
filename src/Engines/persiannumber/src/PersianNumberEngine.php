<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianNumber;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Str\StringEngine;

/**
 * موتور ۷۸ — Persian Number: تبدیل ارقام فارسی↔انگلیسی، املای عدد، و قالب‌بندی مبلغ.
 *
 * HIGH (گروه ۸): `toPersian`/`toEnglish` اکنون به StringEngine واگذار می‌شوند تا
 * ارقام Arabic-Indic `٠-٩` نیز پوشش داده شوند (`toEnglish('١٢٣')==='123'`).
 * دیپلیکیشن با StringEngine حذف شد — یک منبع حقیقت.
 *
 * HIGH: `spell(int)` عدد را به فارسی برمی‌گرداند (۰ تا ۹۹۹٬۹۹۹٬۹۹۹) — برای مبالغ
 * چک. `currency(int,unit,rial)` با جداکنندهٔ هزارگان فارسی و یکا؛ مقادیر منفی
 * با «منفی». `format(int,pattern)` قالب‌بندی عمومی با ارقام فارسی.
 *
 * phase 810، layer 0، group persian-first، profile shared+full، survival vital.
 */
final class PersianNumberEngine extends AbstractEngine
{
    public function __construct(private readonly StringEngine $str)
    {
    }

    /** تبدیل ارقام انگلیسی به فارسی (واگذاری به StringEngine). */
    public function toPersian(string $text): string
    {
        return $this->str::toPersianDigits($text);
    }

    /** تبدیل ارقام فارسی/عربی به انگلیسی (Arabic-Indic `٠-٩` پوشش داده می‌شود). */
    public function toEnglish(string $text): string
    {
        return $this->str::toEnglishDigits($text);
    }

    /** قالب‌بندی با جداکنندهٔ هزارگان فارسی (٬، پیش‌فرض) و ارقام فارسی. */
    public function format(int $n, string $pattern = ','): string
    {
        $glue = $pattern === '' ? ',' : $pattern;
        $ascii = number_format(abs($n), 0, '.', $glue);

        return $this->toPersian(str_replace($glue, "\u{066C}", $ascii));
    }

    /**
     * قالب‌بندی مبلغ با جداکنندهٔ هزارگان فارسی (٬) و یکا.
     * مقادیر منفی با پیشوند «منفی». $rial=true یکا را روی «ریال» تنظیم می‌کند.
     */
    public function currency(int $amount, string $unit = 'تومان', bool $rial = false): string
    {
        $sign = $amount < 0 ? 'منفی ' : '';
        $unitText = $rial ? 'ریال' : $unit;
        $ascii = number_format(abs($amount), 0, '.', ',');

        return $sign . $this->toPersian(str_replace(',', "\u{066C}", $ascii)) . ' ' . $unitText;
    }

    /**
     * املای عدد به فارسی (۰ تا ۹۹۹٬۹۹۹٬۹۹۹) با «و» به‌عنوان پیوندنده.
     * `spell(0)==='صفر'`، `spell(123)==='یکصد و بیست و سه'`،
     * `spell(1000000)==='یک میلیون'`.
     */
    public function spell(int $n): string
    {
        return $this->spellNumber($n);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-number',
            version: '0.1.0',
            name: 'Persian Number',
            persianName: 'اعداد فارسی',
            contract: 'EngineContract',
            layer: 0,
            phase: 810,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: ['engine.string'],
            swappable: false,
            minImplementations: 1,
        );
    }

    // ==== منطق املای فارسی ====

    /** نقشهٔ یگان و دهگان و سدهگان. */
    private const ONES = [
        0 => '', 1 => 'یک', 2 => 'دو', 3 => 'سه', 4 => 'چهار', 5 => 'پنج',
        6 => 'شش', 7 => 'هفت', 8 => 'هشت', 9 => 'نه', 10 => 'ده',
        11 => 'یازده', 12 => 'دوازده', 13 => 'سیزده', 14 => 'چهارده', 15 => 'پانزده',
        16 => 'شانزده', 17 => 'هفده', 18 => 'هجده', 19 => 'نوزده',
    ];

    /** @var array<int,string> دهگان */
    private const TENS = [
        2 => 'بیست', 3 => 'سی', 4 => 'چهل', 5 => 'پنجاه', 6 => 'شصت',
        7 => 'هفتاد', 8 => 'هشتاد', 9 => 'نود',
    ];

    /** @var array<int,string> سدهگان (۱۰۰/۲۰۰/…/۹۰۰) */
    private const HUNDREDS = [
        1 => 'یکصد', 2 => 'دویست', 3 => 'سیصد', 4 => 'چهارصد', 5 => 'پانصد',
        6 => 'ششصد', 7 => 'هفتصد', 8 => 'هشتصد', 9 => 'نهصد',
    ];

    private function spellNumber(int $n): string
    {
        if ($n === 0) {
            return 'صفر';
        }
        if ($n < 0) {
            return 'منفی ' . $this->spellNumber(-$n);
        }
        $parts = [];
        $millions = intdiv($n, 1_000_000);
        $rest = $n % 1_000_000;
        if ($millions > 0) {
            $parts[] = $this->spellTriplet($millions) . ' میلیون';
        }
        $thousands = intdiv($rest, 1000);
        $rest %= 1000;
        if ($thousands > 0) {
            $parts[] = $this->spellTriplet($thousands) . ' هزار';
        }
        if ($rest > 0) {
            $parts[] = $this->spellTriplet($rest);
        }

        return implode(' و ', $parts);
    }

    private function spellTriplet(int $n): string
    {
        $parts = [];
        $h = intdiv($n, 100);
        $rest = $n % 100;
        if ($h > 0) {
            $parts[] = self::HUNDREDS[$h];
        }
        if ($rest > 0) {
            if ($rest < 20) {
                $parts[] = self::ONES[$rest];
            } else {
                $t = intdiv($rest, 10);
                $o = $rest % 10;
                $parts[] = self::TENS[$t];
                if ($o > 0) {
                    $parts[] = self::ONES[$o];
                }
            }
        }

        return implode(' و ', $parts);
    }
}
