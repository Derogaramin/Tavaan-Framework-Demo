<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianDate;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\PersianDate\Exceptions\PersianDateEngineException;
use Tavaan\Engines\Str\StringEngine;

/**
 * موتور ۷۷ — Persian Date: تقویم جلالی با تبدیل دقیق و کبیسهٔ ۳۳ساله.
 *
 * الگوریتم استاندارد jdf (Pournader–Toossi)؛ تبدیل دوطرفهٔ میلادی↔جلالی و isLeap.
 *
 * HIGH (گروه ۸): ClockEngine تزریق می‌شود؛ `today()` از `clock->now()` تغذیه
 * می‌شود (freezable برای تست). `JalaliDate` VO با اعتبارسنجی هنگام ساخت.
 * `toJalali(DateTime)`/`toGregorian(jy,jm,jd)` تبادل با DateTimeImmutable.
 * `format()`/`formatPersian()` ارقام و نام ماه فارسی تولید می‌کنند.
 *
 * MEDIUM: اعتبارسنجی کران ورودی — `gregorianToJalali(2024, 13, 1)` پرتاب
 * می‌کند (gm=13 قبلاً سکوت زباله می‌ساخت).
 *
 * phase 800، layer 1، group persian-first، profile shared+full، survival vital.
 */
final class PersianDateEngine extends AbstractEngine
{
    public function __construct(
        private readonly ClockEngine $clock,
        private readonly StringEngine $str = new StringEngine(),
    ) {
    }

    /** @return array{0:int,1:int,2:int} [jy, jm, jd] */
    public function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $this->guardGregorianBounds($gy, $gm, $gd);
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        if ($gy <= 1600) {
            $jy = 0;
            $gy -= 621;
        } else {
            $jy = 979;
            $gy -= 1600;
        }
        $gy2 = ($gm > 2) ? $gy + 1 : $gy;
        $days = (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }

    /** @return array{0:int,1:int,2:int} [gy, gm, gd] */
    public function jalaliToGregorian(int $jy, int $jm, int $jd): array
    {
        $this->guardJalaliBounds($jy, $jm, $jd);
        if ($jy <= 979) {
            $gy = 621;
        } else {
            $jy -= 979;
            $gy = 1600;
        }
        $days = (365 * $jy) + (intdiv($jy, 33) * 8) + intdiv(($jy % 33) + 3, 4) + 78 + $jd + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy += 400 * intdiv($days, 146097);
        $days %= 146097;
        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $sal_a = [0, 31, (($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $gm = 0;
        foreach ($sal_a as $i => $v) {
            if ($gd <= $v) {
                $gm = $i;
                break;
            }
            $gd -= $v;
        }

        return [$gy, $gm, $gd];
    }

    /** کبیسهٔ جلالی (چرخهٔ ۳۳ساله). */
    public function isLeap(int $jy): bool
    {
        return JalaliDate::isLeap($jy);
    }

    /** قالب‌بندی با ارقام فارسی (پیش‌فرض `Y/m/d` → ۱۴۰۴/۰۱/۰۱). */
    public function format(int $jy, int $jm, int $jd, string $pattern = 'Y/m/d'): string
    {
        $ascii = match ($pattern) {
            'Y/m/d' => sprintf('%04d/%02d/%02d', $jy, $jm, $jd),
            'Y-m-d' => sprintf('%04d-%02d-%02d', $jy, $jm, $jd),
            default => $this->applyPattern($pattern, $jy, $jm, $jd),
        };

        return $this->str::toPersianDigits($ascii);
    }

    /** قالب‌بندی فارسی کامل: «۱ فروردین ۱۴۰۴». */
    public function formatPersian(int $jy, int $jm, int $jd): string
    {
        return $this->str::toPersianDigits((string) $jd) . ' ' . PersianMonth::fromNumber($jm)
            . ' ' . $this->str::toPersianDigits((string) $jy);
    }

    /** قالب‌بندی از روی JalaliDate VO. */
    public function formatDate(JalaliDate $date, string $pattern = 'Y/m/d'): string
    {
        return $this->format($date->jy, $date->jm, $date->jd, $pattern);
    }

    /** قالب‌بندی فارسی از روی JalaliDate VO. */
    public function formatDatePersian(JalaliDate $date): string
    {
        return $this->formatPersian($date->jy, $date->jm, $date->jd);
    }

    /** @return array{0:int,1:int,2:int} امروز به جلالی (از Clock — freezable). */
    public function today(): array
    {
        $now = $this->clock->now();

        return $this->gregorianToJalali((int) $now->format('Y'), (int) $now->format('n'), (int) $now->format('j'));
    }

    /** تبدیل DateTimeImmutable به JalaliDate (نقطهٔ ورود DateTime I/O). */
    public function toJalali(\DateTimeImmutable $dt): JalaliDate
    {
        [$jy, $jm, $jd] = $this->gregorianToJalali((int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j'));

        return new JalaliDate($jy, $jm, $jd);
    }

    /** تبدیل برعکس: JalaliDate → DateTimeImmutable (در UTC، نیمه‌شب). */
    public function toGregorian(int $jy, int $jm, int $jd): \DateTimeImmutable
    {
        [$gy, $gm, $gd] = $this->jalaliToGregorian($jy, $jm, $jd);
        $padded = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $padded);
        if ($dt === false) {
            PersianDateEngineException::raise(
                'تبدیل جلالی→میلادی ناموفق — jalali→gregorian conversion failed',
                ['jy' => $jy, 'jm' => $jm, 'jd' => $jd],
            );
        }

        return $dt;
    }

    /** اختلاف دو تاریخ جلالی به‌صورت DateInterval (از طریق میلادی). */
    public function diff(JalaliDate $a, JalaliDate $b): \DateInterval
    {
        return $this->toGregorian($a->jy, $a->jm, $a->jd)
            ->diff($this->toGregorian($b->jy, $b->jm, $b->jd));
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-date',
            version: '0.1.0',
            name: 'Persian Date',
            persianName: 'تقویم جلالی',
            contract: 'EngineContract',
            layer: 1,
            phase: 800,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: ['engine.clock'],
            swappable: false,
            minImplementations: 1,
        );
    }

    // ==== کرانه‌ها و الگو ====

    private function guardGregorianBounds(int $gy, int $gm, int $gd): void
    {
        if ($gm < 1 || $gm > 12) {
            PersianDateEngineException::raise(
                'ماه میلادی خارج از بازه — gregorian month out of range: ' . $gm,
                ['gy' => $gy, 'gm' => $gm, 'gd' => $gd],
            );
        }
        if ($gd < 1 || $gd > 31) {
            PersianDateEngineException::raise(
                'روز میلادی خارج از بازه — gregorian day out of range: ' . $gd,
                ['gy' => $gy, 'gm' => $gm, 'gd' => $gd],
            );
        }
    }

    private function guardJalaliBounds(int $jy, int $jm, int $jd): void
    {
        if ($jm < 1 || $jm > 12) {
            PersianDateEngineException::raise(
                'ماه جلالی خارج از بازه — jalali month out of range: ' . $jm,
                ['jy' => $jy, 'jm' => $jm, 'jd' => $jd],
            );
        }
        $maxDay = JalaliDate::monthLength($jy, $jm);
        if ($jd < 1 || $jd > $maxDay) {
            PersianDateEngineException::raise(
                'روز جلالی خارج از بازه — jalali day out of range: ' . $jd,
                ['jy' => $jy, 'jm' => $jm, 'jd' => $jd, 'maxDay' => $maxDay],
            );
        }
    }

    private function applyPattern(string $pattern, int $jy, int $jm, int $jd): string
    {
        return strtr($pattern, [
            'Y' => sprintf('%04d', $jy),
            'm' => sprintf('%02d', $jm),
            'd' => sprintf('%02d', $jd),
            'F' => PersianMonth::fromNumber($jm),
        ]);
    }
}
