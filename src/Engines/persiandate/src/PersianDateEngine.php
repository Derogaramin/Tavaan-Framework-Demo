<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianDate;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۷ — Persian Date: تقویم جلالی با تبدیل دقیق و کبیسهٔ ۳۳ساله.
 *
 * الگوریتم استاندارد jdf (Pournader–Toossi)؛ تبدیل دوطرفهٔ میلادی↔جلالی و isLeap.
 * phase 800، layer 1، group persian-first، profile shared+full، survival vital.
 */
final class PersianDateEngine extends AbstractEngine
{
    /** @return array{0:int,1:int,2:int} [jy, jm, jd] */
    public function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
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
        $breaks = [1, 5, 9, 13, 17, 22, 26, 30];
        $r = (($jy % 33) + 33) % 33;

        return in_array($r, $breaks, true);
    }

    public function format(int $jy, int $jm, int $jd): string
    {
        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }

    /** @return array{0:int,1:int,2:int} امروز به جلالی */
    public function today(): array
    {
        $now = getdate();

        return $this->gregorianToJalali((int) $now['year'], (int) $now['mon'], (int) $now['mday']);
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
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
