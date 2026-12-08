<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianDate;

use Tavaan\Engines\PersianDate\Exceptions\PersianDateEngineException;

/**
 * مقدار-شیء تاریخ جلالی — تغییرناپذیر با اعتبارسنجی هنگام ساخت.
 *
 * `JalaliDate(1403, 12, 30)` در سال کبیسهٔ ۱۴۰۳ معتبر است؛
 * `JalaliDate(1403, 13, 1)` یا `JalaliDate(1403, 12, 31)` پرتاب می‌کند.
 * الگوریتم کبیسه چرخهٔ ۳۳ساله است (Pournader–Toossi).
 */
final readonly class JalaliDate
{
    public function __construct(
        public int $jy,
        public int $jm,
        public int $jd,
    ) {
        if ($jm < 1 || $jm > 12) {
            PersianDateEngineException::raise(
                'ماه جلالی خارج از بازه — jalali month out of range: ' . $jm,
                ['jy' => $jy, 'jm' => $jm, 'jd' => $jd],
            );
        }
        $maxDay = self::monthLength($jy, $jm);
        if ($jd < 1 || $jd > $maxDay) {
            PersianDateEngineException::raise(
                'روز جلالی خارج از بازه — jalali day out of range: ' . $jd . ' (ماه ' . $jm . ' طول ' . $maxDay . ')',
                ['jy' => $jy, 'jm' => $jm, 'jd' => $jd, 'maxDay' => $maxDay],
            );
        }
    }

    /** طول ماه جلالی (۱۶۶ = ۳۱ روز برای ماه‌های ۱..۶، ۳۰ روز برای ۷..۱۱، ۲۹/۳۰ اسفند). */
    public static function monthLength(int $jy, int $jm): int
    {
        if ($jm <= 6) {
            return 31;
        }
        if ($jm <= 11) {
            return 30;
        }
        // اسفند: ۳۰ در کبیسه، ۲۹ در غیر آن.
        return self::isLeap($jy) ? 30 : 29;
    }

    /** کبیسهٔ جلالی (چرخهٔ ۳۳ساله). */
    public static function isLeap(int $jy): bool
    {
        $breaks = [1, 5, 9, 13, 17, 22, 26, 30];
        $r = (($jy % 33) + 33) % 33;

        return in_array($r, $breaks, true);
    }

    /** @return array{0:int,1:int,2:int} */
    public function toArray(): array
    {
        return [$this->jy, $this->jm, $this->jd];
    }

    public function monthName(): string
    {
        return PersianMonth::fromNumber($this->jm);
    }
}
