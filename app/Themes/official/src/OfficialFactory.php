<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official;

/**
 * کارخانهٔ تم رسمی — ساخت با چیدمان پیش‌فرض یا دلخواه.
 */
final class OfficialFactory
{
    public static function create(): Official
    {
        return new Official();
    }

    public static function createWithLayout(Layout $layout): Official
    {
        return new Official($layout);
    }
}
