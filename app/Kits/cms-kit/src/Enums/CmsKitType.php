<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Enums;

/**
 * نوع (variant) کیت CMS — حالت‌های راه‌اندازی.
 *
 *  - Standard:      CMS کامل (نوع‌محتوا + تاکسونومی + منو + بلوک).
 *  - Headless:      فقط API محتوا (بدون تم/رندر).
 *  - Multilingual:  چندزبانه با ترجمهٔ ورودی‌ها.
 */
enum CmsKitType: string
{
    case Standard = 'standard';
    case Headless = 'headless';
    case Multilingual = 'multilingual';

    public function persianLabel(): string
    {
        return match ($this) {
            self::Standard => 'استاندارد',
            self::Headless => 'بدون‌رابط (Headless)',
            self::Multilingual => 'چندزبانه',
        };
    }
}
