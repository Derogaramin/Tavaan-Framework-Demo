<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianAddress;

/**
 * استان‌های ایران (۳۱ استان با نام فارسی) — استاندارد تقسیمات کشوری.
 */
enum Province: string
{
    case Tehran          = 'تهران';
    case Isfahan         = 'اصفهان';
    case Fars            = 'فارس';
    case KhorasanRazavi  = 'خراسان رضوی';
    case KhorasanNorth   = 'خراسان شمالی';
    case KhorasanSouth   = 'خراسان جنوبی';
    case AzarbaijanEast  = 'آذربایجان شرقی';
    case AzarbaijanWest  = 'آذربایجان غربی';
    case Gilan           = 'گیلان';
    case Mazandaran      = 'مازندران';
    case Golestan        = 'گلستان';
    case Khuzestan       = 'خوزستان';
    case Kermanshah      = 'کرمانشاه';
    case Kurdistan       = 'کردستان';
    case Hamedan         = 'همدان';
    case Markazi         = 'مرکزی';
    case Qom             = 'قم';
    case Qazvin          = 'قزوین';
    case Zanjan          = 'زنجان';
    case Ardabil         = 'اردبیل';
    case Semnan          = 'سمنان';
    case Alborz          = 'البرز';
    case Lorestan        = 'لرستان';
    case Ilam            = 'ایلام';
    case Bushehr         = 'بوشهر';
    case Hormozgan       = 'هرمزگان';
    case Sistan          = 'سیستان و بلوچستان';
    case Chaharmahal     = 'چهارمحال و بختیاری';
    case Kohgiluyeh      = 'کهگیلویه و بویراحمد';
    case Kerman          = 'کرمان';
    case Yazd            = 'یزد';

    /** آیا نام فارسی یک استان معتبر است؟ */
    public static function isValidName(string $name): bool
    {
        foreach (self::cases() as $case) {
            if ($case->value === $name) {
                return true;
            }
        }

        return false;
    }
}
