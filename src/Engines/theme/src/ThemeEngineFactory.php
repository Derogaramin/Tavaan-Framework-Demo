<?php

declare(strict_types=1);

namespace Tavaan\Engines\Theme;

use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\View\ViewEngine;

/**
 * کارخانهٔ موتور تم.
 *
 * وابستگی واقعی تزریق می‌شود: FileEngine (الزامی) + ViewEngine (اختیاری؛
 * برای addPath پل تم→View). هیچ‌سازی بدون آرگومان مجاز نیست.
 */
final class ThemeEngineFactory
{
    public static function create(FileEngine $file, ?ViewEngine $view = null): ThemeEngine
    {
        return new ThemeEngine($file, $view);
    }
}
