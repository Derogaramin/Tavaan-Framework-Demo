<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official\Enums;

/**
 * نوع (variant) تم رسمی — حالت‌های چیدمان.
 *
 *  - Default: چیدمان کامل چهارناحیه‌ای.
 *  - Minimal: فقط main (بدون sidebar/header/footer).
 *  - Rtl:    چیدمان RTL با اولویت راست‌چین.
 */
enum OfficialType: string
{
    case Default = 'default';
    case Minimal = 'minimal';
    case Rtl = 'rtl';

    public function persianLabel(): string
    {
        return match ($this) {
            self::Default => 'استاندارد',
            self::Minimal => 'حداقلی',
            self::Rtl => 'راست‌چین',
        };
    }
}
