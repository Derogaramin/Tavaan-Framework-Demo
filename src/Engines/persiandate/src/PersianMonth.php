<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianDate;

/**
 * ماه‌های تقویم جلالی (۱۲ نام فارسی: فروردین … اسفند).
 */
enum PersianMonth: int
{
    case Farvardin = 1;
    case Ordibehesht = 2;
    case Khordad = 3;
    case Tir = 4;
    case Mordad = 5;
    case Shahrivar = 6;
    case Mehr = 7;
    case Aban = 8;
    case Azar = 9;
    case Dey = 10;
    case Bahman = 11;
    case Esfand = 12;

    public function name(): string
    {
        return match ($this) {
            self::Farvardin   => 'فروردین',
            self::Ordibehesht => 'اردیبهشت',
            self::Khordad     => 'خرداد',
            self::Tir         => 'تیر',
            self::Mordad      => 'مرداد',
            self::Shahrivar   => 'شهریور',
            self::Mehr        => 'مهر',
            self::Aban        => 'آبان',
            self::Azar        => 'آذر',
            self::Dey         => 'دی',
            self::Bahman      => 'بهمن',
            self::Esfand      => 'اسفند',
        };
    }

    /** نام فارسی از روی شمارهٔ ماه (۱..۱۲). */
    public static function fromNumber(int $month): string
    {
        return self::from($month)->name();
    }
}
