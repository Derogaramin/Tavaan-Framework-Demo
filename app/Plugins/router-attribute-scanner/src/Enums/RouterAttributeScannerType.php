<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner\Enums;

/**
 * نوع (variant) پویشگر — رفتار در برابر نقص.
 *
 *  - Strict:  متدها باید دقیقاً مطابق قرارداد باشند؛ نقص رد می‌شود.
 *  - Lenient: متدهای بدون ویژگی نادیده گرفته می‌شوند.
 */
enum RouterAttributeScannerType: string
{
    case Strict = 'strict';
    case Lenient = 'lenient';

    public function persianLabel(): string
    {
        return match ($this) {
            self::Strict => 'سخت‌گیرانه',
            self::Lenient => 'سهل‌گیرانه',
        };
    }
}
