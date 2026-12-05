<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Enums;

/**
 * نوع (variant) ماژول وبلاگ — حالت‌های محتوایی.
 *
 *  - Standard:   وبلاگ متنی با نوشته‌های متوالی.
 *  - Photoblog:  وبلاگ تصویرمحور (رسانهٔ غالب).
 *  - Newsletter: خبرنامه با دورهٔ انتشار زمان‌بندی‌شده.
 */
enum BlogType: string
{
    case Standard = 'standard';
    case Photoblog = 'photoblog';
    case Newsletter = 'newsletter';

    public function persianLabel(): string
    {
        return match ($this) {
            self::Standard => 'استاندارد',
            self::Photoblog => 'فتوبلاگ',
            self::Newsletter => 'خبرنامه',
        };
    }
}
